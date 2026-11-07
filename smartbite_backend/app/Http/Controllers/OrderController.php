<?php

namespace App\Http\Controllers;

use App\Models\MenuItem;
use App\Models\MenuItemModifier;
use App\Models\Modifier;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderItemModifier;
use App\Models\PaymentItem;
use App\Support\Ids;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderController extends Controller
{
    // Keep earlier open orders accessible so their remaining balance can be paid.
    public function index()
    {
        $anchor = now()->subHours(2);
        $startDate = $anchor->toDateString();
        $endDate = $anchor->copy()->addDay()->toDateString();

        $orders = Order::where('Waiter_User_ID', Auth::id())
            ->where(function ($query) use ($startDate, $endDate) {
                $query->where('OrderStatus', 'Open')
                    ->orWhere(fn ($q) => $q->whereDate('OrderDate', $startDate)->where('OrderTime', '>=', '02:00:00'))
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
            'items.*.menu_item_id' => 'required|string',
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.remark' => 'nullable|string|max:255',
            'items.*.modifier_ids' => 'array',
            'items.*.modifier_ids.*' => 'string',
        ]);

        $items = $validated['items'];

        // Batch every reference lookup. The old `exists` rules and
        // createOrderItem() ran one query per line and per modifier.
        $menuItemIds = array_values(array_unique(array_column($items, 'menu_item_id')));
        $menuItems = MenuItem::whereIn('MenuItem_ID', $menuItemIds)->get()->keyBy('MenuItem_ID');

        if ($missing = array_values(array_diff($menuItemIds, $menuItems->keys()->all()))) {
            throw ValidationException::withMessages([
                'items' => 'Unknown menu item(s): '.implode(', ', $missing).'.',
            ]);
        }

        $modifierIds = array_values(array_unique(array_merge([], ...array_map(
            fn ($item) => $item['modifier_ids'] ?? [],
            $items
        ))));

        $modifiers = $modifierIds
            ? Modifier::whereIn('Modifier_ID', $modifierIds)->get()->keyBy('Modifier_ID')
            : collect();

        if ($missing = array_values(array_diff($modifierIds, $modifiers->keys()->all()))) {
            throw ValidationException::withMessages([
                'items' => 'Unknown modifier(s): '.implode(', ', $missing).'.',
            ]);
        }

        // Which modifiers each menu item actually offers — one query for all.
        $offered = $modifierIds
            ? MenuItemModifier::whereIn('MenuItem_ID', $menuItemIds)
                ->whereIn('Modifier_ID', $modifierIds)
                ->get()
                ->groupBy('MenuItem_ID')
                ->map(fn ($rows) => $rows->pluck('Modifier_ID')->all())
            : collect();

        foreach ($items as $item) {
            if (array_diff($item['modifier_ids'] ?? [], $offered->get($item['menu_item_id'], []))) {
                abort(422, 'One or more modifiers are not available for this menu item.');
            }
        }

        $now = now();
        $orderId = Ids::make('order_id_seq', 'ORD', 5);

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

        $modifierRowCount = array_sum(array_map(
            fn ($item) => count($item['modifier_ids'] ?? []),
            $items
        ));
        $orderItemIds = Ids::makeMany('order_item_id_seq', 'OIT', 5, count($items));
        $orderItemModifierIds = $modifierRowCount
            ? Ids::makeMany('order_item_modifier_id_seq', 'OIM', 5, $modifierRowCount)
            : [];

        $itemRows = [];
        $modifierRows = [];
        $responseItems = [];
        $total = 0.0;
        $modifierCursor = 0;

        foreach ($items as $index => $item) {
            $menuItem = $menuItems[$item['menu_item_id']];
            $orderItemId = $orderItemIds[$index];
            $unitPrice = (float) $menuItem->Price;
            $responseModifiers = [];

            foreach ($item['modifier_ids'] ?? [] as $modifierId) {
                $modifier = $modifiers[$modifierId];
                $unitPrice += (float) $modifier->PriceChange;

                $modifierRows[] = [
                    'OrderItemModifier_ID' => $orderItemModifierIds[$modifierCursor++],
                    'OrderItem_ID' => $orderItemId,
                    'Modifier_ID' => $modifierId,
                    'PriceDifference' => $modifier->PriceChange,
                ];
                $responseModifiers[] = [
                    'Modifier_ID' => $modifierId,
                    'ModifierName' => $modifier->ModifierName,
                    'PriceDifference' => number_format((float) $modifier->PriceChange, 2, '.', ''),
                ];
            }

            // Floor at 0 so discount modifiers can't push the total negative.
            $subtotal = round(max($unitPrice, 0) * $item['quantity'], 2);
            $total += $subtotal;

            $itemRows[] = [
                'OrderItem_ID' => $orderItemId,
                'Order_ID' => $orderId,
                'MenuItem_ID' => $item['menu_item_id'],
                'Quantity' => $item['quantity'],
                'Subtotal' => $subtotal,
                'Remark' => $item['remark'] ?? null,
            ];
            $responseItems[] = [
                'OrderItem_ID' => $orderItemId,
                'MenuItem_ID' => $item['menu_item_id'],
                'ItemName' => $menuItem->ItemName,
                'Quantity' => $item['quantity'],
                'Subtotal' => number_format($subtotal, 2, '.', ''),
                'Modifiers' => $responseModifiers,
            ];
        }

        DB::table('OrderItem')->insert($itemRows);

        if ($modifierRows) {
            DB::table('OrderItemModifier')->insert($modifierRows);
        }

        $order->update(['TotalAmount' => round($total, 2)]);

        return response()->json([
            ...$order->toArray(),
            'Items' => $responseItems,
        ], 201);
    }

    /**
     * A1: add a new item to an existing Open order (the "add-on" side).
     */
    public function addItem(Request $request, string $id)
    {
        return DB::transaction(function () use ($request, $id) {
        $order = Order::where('Order_ID', $id)->where('Waiter_User_ID', Auth::id())->lockForUpdate()->firstOrFail();
        $this->assertOpen($order);

        $validated = $request->validate([
            'menu_item_id' => 'required|exists:MenuItem,MenuItem_ID',
            'quantity' => 'required|integer|min:1',
            'modifier_ids' => 'array',
            'modifier_ids.*' => 'exists:Modifier,Modifier_ID',
            'remark' => 'nullable|string|max:255',
        ]);

        $orderItem = $this->createOrderItem($id, $validated);
        $this->recalculateTotal($id);

        return response()->json($this->orderItemWithModifiers($orderItem->fresh()), 201);
        });
    }

    /**
     * A1: edit an existing item's quantity/modifiers on an Open order.
     */
    public function updateItem(Request $request, string $id, string $itemId)
    {
        return DB::transaction(function () use ($request, $id, $itemId) {
        $order = Order::where('Order_ID', $id)->where('Waiter_User_ID', Auth::id())->lockForUpdate()->firstOrFail();
        $orderItem = OrderItem::where('Order_ID', $id)->where('OrderItem_ID', $itemId)->firstOrFail();
        $this->assertOpen($order);
        $this->assertPaymentsAreItemized($order->Order_ID);
        $this->assertUnpaidItem($orderItem);

        $validated = $request->validate([
            'quantity' => 'required|integer|min:1',
            'modifier_ids' => 'array',
            'modifier_ids.*' => 'exists:Modifier,Modifier_ID',
            'remark' => 'nullable|string|max:255',
        ]);

        $menuItem = MenuItem::findOrFail($orderItem->MenuItem_ID);
        OrderItemModifier::where('OrderItem_ID', $itemId)->delete();
        $subtotal = $this->assignModifiers($itemId, $menuItem, $validated['quantity'], $validated['modifier_ids'] ?? []);
        $orderItem->update([
            'Quantity' => $validated['quantity'],
            'Subtotal' => $subtotal,
            'Remark' => $validated['remark'] ?? $orderItem->Remark,
        ]);

        $this->recalculateTotal($id);

        return response()->json($this->orderItemWithModifiers($orderItem->fresh()));
        });
    }

    /**
     * A1: remove an item from an Open order.
     */
    public function removeItem(string $id, string $itemId)
    {
        return DB::transaction(function () use ($id, $itemId) {
        $order = Order::where('Order_ID', $id)->where('Waiter_User_ID', Auth::id())->lockForUpdate()->firstOrFail();
        $orderItem = OrderItem::where('Order_ID', $id)->where('OrderItem_ID', $itemId)->firstOrFail();
        $this->assertOpen($order);
        $this->assertPaymentsAreItemized($order->Order_ID);
        $this->assertUnpaidItem($orderItem);

        OrderItemModifier::where('OrderItem_ID', $itemId)->delete();
        $orderItem->delete();

        $this->recalculateTotal($id);

        // No items left — close out the order.
        if (! OrderItem::where('Order_ID', $id)->exists()) {
            $order->update(['OrderStatus' => 'Paid']);
        }

        return response()->json(['message' => 'Item removed.']);
        });
    }

    private function assertOpen(Order $order): void
    {
        if ($order->OrderStatus !== 'Open') {
            abort(409, 'This order has already been paid.');
        }
    }

    private function assertUnpaidItem(OrderItem $item): void
    {
        if (PaymentItem::where('OrderItem_ID', $item->OrderItem_ID)->exists()) {
            abort(409, 'This item has already been included in a payment and cannot be removed.');
        }
    }

    private function assertPaymentsAreItemized(string $orderId): void
    {
        $paymentIds = DB::table('Payment')->where('Order_ID', $orderId)->pluck('Payment_ID');
        $allocatedIds = DB::table('PaymentItem')->whereIn('Payment_ID', $paymentIds)->distinct()->pluck('Payment_ID');
        if ($paymentIds->diff($allocatedIds)->isNotEmpty()) {
            abort(409, 'This order has an earlier payment without an item breakdown, so its items cannot be edited.');
        }
    }

    private function orderWithItems(Order $order): array
    {
        $items = OrderItem::with(['menuItem.category', 'orderItemModifiers.modifier'])->where('Order_ID', $order->Order_ID)->get();

        return [
            ...$order->toArray(),
            'Items' => $items->map(fn ($item) => $this->orderItemWithModifiers($item)),
        ];
    }

    private function orderItemWithModifiers(OrderItem $orderItem): array
    {
        // Eager-load relations if not already loaded.
        $orderItem->loadMissing(['menuItem.category', 'orderItemModifiers.modifier']);

        return [
            'OrderItem_ID' => $orderItem->OrderItem_ID,
            'MenuItem_ID' => $orderItem->MenuItem_ID,
            'ItemName' => $orderItem->menuItem->ItemName ?? null,
            'Category' => $orderItem->menuItem->category->CategoryName ?? null,
            'Quantity' => $orderItem->Quantity,
            'Subtotal' => $orderItem->Subtotal,
            'Remark' => $orderItem->Remark,
            'Modifiers' => $orderItem->orderItemModifiers->map(fn ($m) => [
                'Modifier_ID' => $m->Modifier_ID,
                'ModifierName' => $m->modifier->ModifierName ?? null,
                'PriceDifference' => $m->PriceDifference,
            ]),
        ];
    }

    private function createOrderItem(string $orderId, array $item): OrderItem
    {
        $orderItemId = Ids::make('order_item_id_seq', 'OIT', 5);
        $menuItem = MenuItem::findOrFail($item['menu_item_id']);

        $orderItem = OrderItem::create([
            'OrderItem_ID' => $orderItemId,
            'Order_ID' => $orderId,
            'MenuItem_ID' => $item['menu_item_id'],
            'Quantity' => $item['quantity'],
            'Subtotal' => 0,
            'Remark' => $item['remark'] ?? null,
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
                'OrderItemModifier_ID' => Ids::make('order_item_modifier_id_seq', 'OIM', 5),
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

}
