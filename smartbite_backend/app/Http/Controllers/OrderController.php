<?php

namespace App\Http\Controllers;

use App\Models\MenuItem;
use App\Models\MenuItemModifier;
use App\Models\Modifier;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderItemModifier;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class OrderController extends Controller
{
    // Lists the Waiter's own orders for the current business day (2am–2am), most recent first.
    public function index()
    {
        $anchor = now()->subHours(2);
        $startDate = $anchor->toDateString();
        $endDate = $anchor->copy()->addDay()->toDateString();

        $orders = Order::where('Waiter_User_ID', Auth::id())
            ->where(function ($query) use ($startDate, $endDate) {
                $query->where(fn ($q) => $q->whereDate('OrderDate', $startDate)->where('OrderTime', '>=', '02:00:00'))
                    ->orWhere(fn ($q) => $q->whereDate('OrderDate', $endDate)->where('OrderTime', '<', '02:00:00'));
            })
            ->withCount('orderItems')
            ->orderByDesc('OrderDate')->orderByDesc('OrderTime')
            ->get();

        return response()->json($orders->map(fn ($order) => [
            ...$order->toArray(),
            'ItemCount' => $order->order_items_count,
        ]));
    }

    public function show(string $id)
    {
        $order = Order::where('Order_ID', $id)->where('Waiter_User_ID', Auth::id())->firstOrFail();

        return response()->json($this->orderWithItems($order));
    }

    /**
     * Basic Flow Step 9: submit a new order — status Open.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'order_type' => 'required|in:Dine-in,Takeaway',
            'table_number' => 'nullable|integer',
            'special_remark' => 'nullable|string|max:255',
            'items' => 'required|array|min:1',
            'items.*.menu_item_id' => 'required|exists:MenuItem,MenuItem_ID',
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.modifier_ids' => 'array',
            'items.*.modifier_ids.*' => 'exists:Modifier,Modifier_ID',
        ]);

        $orderId = $this->nextId('ORD');
        $now = now();

        $order = Order::create([
            'Order_ID' => $orderId,
            'Waiter_User_ID' => Auth::id(),
            'OrderType' => $validated['order_type'],
            'TableNumber' => $validated['table_number'] ?? null,
            'OrderStatus' => 'Open',
            'TotalAmount' => 0,
            'SpecialRemark' => $validated['special_remark'] ?? null,
            'OrderDate' => $now->toDateString(),
            'OrderTime' => $now->toTimeString(),
        ]);

        foreach ($validated['items'] as $item) {
            $this->createOrderItem($orderId, $item);
        }

        $this->recalculateTotal($orderId);

        return response()->json($this->orderWithItems($order->fresh()), 201);
    }

    /**
     * A1: add a new item to an existing Open order (the "add-on" side).
     */
    public function addItem(Request $request, string $id)
    {
        $order = Order::where('Order_ID', $id)->where('Waiter_User_ID', Auth::id())->firstOrFail();
        $this->assertMutable($order);

        $validated = $request->validate([
            'menu_item_id' => 'required|exists:MenuItem,MenuItem_ID',
            'quantity' => 'required|integer|min:1',
            'modifier_ids' => 'array',
            'modifier_ids.*' => 'exists:Modifier,Modifier_ID',
        ]);

        $orderItem = $this->createOrderItem($id, $validated);
        $this->recalculateTotal($id);

        return response()->json($this->orderItemWithModifiers($orderItem->fresh()), 201);
    }

    /**
     * A1: edit an existing item's quantity/modifiers on an Open order.
     */
    public function updateItem(Request $request, string $id, string $itemId)
    {
        $order = Order::where('Order_ID', $id)->where('Waiter_User_ID', Auth::id())->firstOrFail();
        $orderItem = OrderItem::where('Order_ID', $id)->where('OrderItem_ID', $itemId)->firstOrFail();
        $this->assertMutable($order);

        $validated = $request->validate([
            'quantity' => 'required|integer|min:1',
            'modifier_ids' => 'array',
            'modifier_ids.*' => 'exists:Modifier,Modifier_ID',
        ]);

        $menuItem = MenuItem::findOrFail($orderItem->MenuItem_ID);
        OrderItemModifier::where('OrderItem_ID', $itemId)->delete();

        $subtotal = $this->assignModifiers($itemId, $menuItem, $validated['quantity'], $validated['modifier_ids'] ?? []);
        $orderItem->update(['Quantity' => $validated['quantity'], 'Subtotal' => $subtotal]);

        $this->recalculateTotal($id);

        return response()->json($this->orderItemWithModifiers($orderItem->fresh()));
    }

    /**
     * A1: remove an item from an Open order.
     */
    public function removeItem(string $id, string $itemId)
    {
        $order = Order::where('Order_ID', $id)->where('Waiter_User_ID', Auth::id())->firstOrFail();
        $orderItem = OrderItem::where('Order_ID', $id)->where('OrderItem_ID', $itemId)->firstOrFail();
        $this->assertMutable($order);

        OrderItemModifier::where('OrderItem_ID', $itemId)->delete();
        $orderItem->delete();

        $this->recalculateTotal($id);

        // No items left — close out the order.
        if (! OrderItem::where('Order_ID', $id)->exists()) {
            $order->update(['OrderStatus' => 'Paid']);
        }

        return response()->json(['message' => 'Item removed.']);
    }

    // Blocks item changes once the order is paid or has any payment recorded.
    private function assertMutable(Order $order): void
    {
        if ($order->OrderStatus !== 'Open') {
            abort(409, 'This order has already been paid.');
        }

        if (Payment::where('Order_ID', $order->Order_ID)->exists()) {
            abort(409, 'This order already has a payment recorded and can no longer be modified.');
        }
    }

    private function orderWithItems(Order $order): array
    {
        $items = OrderItem::with(['menuItem', 'orderItemModifiers.modifier'])->where('Order_ID', $order->Order_ID)->get();

        return [
            ...$order->toArray(),
            'Items' => $items->map(fn ($item) => $this->orderItemWithModifiers($item)),
        ];
    }

    private function orderItemWithModifiers(OrderItem $orderItem): array
    {
        // Eager-load relations if not already loaded.
        $orderItem->loadMissing(['menuItem', 'orderItemModifiers.modifier']);

        return [
            'OrderItem_ID' => $orderItem->OrderItem_ID,
            'MenuItem_ID' => $orderItem->MenuItem_ID,
            'ItemName' => $orderItem->menuItem->ItemName ?? null,
            'Quantity' => $orderItem->Quantity,
            'Subtotal' => $orderItem->Subtotal,
            'Modifiers' => $orderItem->orderItemModifiers->map(fn ($m) => [
                'Modifier_ID' => $m->Modifier_ID,
                'ModifierName' => $m->modifier->ModifierName ?? null,
                'PriceDifference' => $m->PriceDifference,
            ]),
        ];
    }

    private function createOrderItem(string $orderId, array $item): OrderItem
    {
        $orderItemId = $this->nextId('OIT');
        $menuItem = MenuItem::findOrFail($item['menu_item_id']);

        $orderItem = OrderItem::create([
            'OrderItem_ID' => $orderItemId,
            'Order_ID' => $orderId,
            'MenuItem_ID' => $item['menu_item_id'],
            'Quantity' => $item['quantity'],
            'Subtotal' => 0,
        ]);

        $subtotal = $this->assignModifiers($orderItemId, $menuItem, $item['quantity'], $item['modifier_ids'] ?? []);
        $orderItem->update(['Subtotal' => $subtotal]);

        return $orderItem;
    }

    // Creates the OrderItemModifier rows and returns the computed line subtotal.
    private function assignModifiers(string $orderItemId, MenuItem $menuItem, int $quantity, array $modifierIds): float
    {
        $unitPrice = (float) $menuItem->Price;

        if (! empty($modifierIds)) {
            // Only allow modifiers actually linked to this menu item.
            $eligibleIds = MenuItemModifier::where('MenuItem_ID', $menuItem->MenuItem_ID)
                ->whereIn('Modifier_ID', $modifierIds)
                ->pluck('Modifier_ID')
                ->all();

            if (array_diff($modifierIds, $eligibleIds)) {
                abort(422, 'One or more modifiers are not available for this menu item.');
            }
        }

        // Batch-fetch modifiers instead of one query each.
        $modifiers = Modifier::whereIn('Modifier_ID', $modifierIds)->get()->keyBy('Modifier_ID');

        foreach ($modifierIds as $modifierId) {
            $modifier = $modifiers[$modifierId];
            $unitPrice += (float) $modifier->PriceChange;

            OrderItemModifier::create([
                'OrderItemModifier_ID' => $this->nextId('OIM'),
                'OrderItem_ID' => $orderItemId,
                'Modifier_ID' => $modifierId,
                'PriceDifference' => $modifier->PriceChange,
            ]);
        }

        // Floor at 0 so discount modifiers can't push the total negative.
        return max($unitPrice, 0) * $quantity;
    }

    private function recalculateTotal(string $orderId): void
    {
        $total = OrderItem::where('Order_ID', $orderId)->sum('Subtotal');
        Order::where('Order_ID', $orderId)->update(['TotalAmount' => $total]);
    }

    private function nextId(string $prefix): string
    {
        [$table, $column] = match ($prefix) {
            'ORD' => ['Order', 'Order_ID'],
            'OIT' => ['OrderItem', 'OrderItem_ID'],
            'OIM' => ['OrderItemModifier', 'OrderItemModifier_ID'],
            default => throw new \InvalidArgumentException(
                "Unknown ID prefix: {$prefix}"
            ),
        };

        $number = DB::table($table)
            ->whereRaw(
                '"' . $column . '" ~ ?',
                ['^' . $prefix . '[0-9]+$']
            )
            ->selectRaw(
                'MAX(CAST(SUBSTRING("' . $column . '" FROM ' .
                (strlen($prefix) + 1) . ') AS BIGINT)) AS max_id'
            )
            ->value('max_id');

        $nextNumber = ($number ?? 0) + 1;

        return $prefix . str_pad(
            (string) $nextNumber,
            5,
            '0',
            STR_PAD_LEFT
        );
    }
}
