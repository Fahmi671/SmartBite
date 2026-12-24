<?php

namespace App\Http\Controllers;

use App\Models\MenuItem;
use App\Models\MenuItemModifier;
use App\Models\Modifier;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderItemModifier;
use App\Models\Payment;
use App\Models\PaymentItem;
use App\Models\PrintJob;
use App\Support\Ids;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

// Takes and changes orders for the waiter app. A waiter can only see their own orders.
class OrderController extends Controller
{
    // Lists the waiter's orders of this working day. Older open orders stay in the list, so they can still be paid.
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

    // Returns one order with its items.
    public function show(string $id)
    {
        $order = Order::where('Order_ID', $id)->where('Waiter_User_ID', Auth::id())->firstOrFail();

        return response()->json($this->orderWithItems($order));
    }

    /**
     * Saves a new order with its items and modifiers. The order starts as Open.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'order_type' => 'required|in:Dine-in,Takeaway',
            'table_number' => 'required_if:order_type,Dine-in|nullable|integer|between:1,999',
            'special_remark' => 'nullable|string|max:255',
            'items' => 'required|array|min:1',
            'items.*.menu_item_id' => 'required|string',
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.remark' => 'nullable|string|max:255',
            'items.*.modifier_ids' => 'array',
            'items.*.modifier_ids.*' => 'string',
        ]);

        $items = $validated['items'];

        // Get all the chosen menu items in one query, and stop if one does not exist.
        $menuItemIds = array_values(array_unique(array_column($items, 'menu_item_id')));
        $menuItems = MenuItem::whereIn('MenuItem_ID', $menuItemIds)->get()->keyBy('MenuItem_ID');

        if ($missing = array_values(array_diff($menuItemIds, $menuItems->keys()->all()))) {
            throw ValidationException::withMessages([
                'items' => 'Unknown menu item(s): '.implode(', ', $missing).'.',
            ]);
        }

        foreach ($menuItems as $menuItem) {
            $this->assertAvailable($menuItem);
        }

        // Do the same for the chosen modifiers.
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

        // All or nothing, so a failure can't leave an empty order behind.
        return DB::transaction(function () use ($validated, $items, $menuItems, $modifiers) {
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

            // Work out the price of each item, and prepare the rows to save.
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
        });
    }

    /**
     * Saves every change the waiter made to an Open order, together with one kitchen ticket.
     * All or nothing: if any change or the ticket fails, the order stays as it was.
     */
    public function saveChanges(Request $request, string $id)
    {
        $validated = $request->validate([
            'add' => 'array',
            'add.*.menu_item_id' => 'required|exists:MenuItem,MenuItem_ID',
            'add.*.quantity' => 'required|integer|min:1',
            'add.*.modifier_ids' => 'array',
            'add.*.modifier_ids.*' => 'exists:Modifier,Modifier_ID',
            'add.*.remark' => 'nullable|string|max:255',
            'update' => 'array',
            'update.*.order_item_id' => 'required|string|distinct',
            'update.*.quantity' => 'required|integer|min:1',
            'update.*.modifier_ids' => 'array',
            'update.*.modifier_ids.*' => 'exists:Modifier,Modifier_ID',
            'update.*.remark' => 'nullable|string|max:255',
            'remove' => 'array',
            'remove.*' => 'string|distinct',
        ]);
        $add = $validated['add'] ?? [];
        $update = $validated['update'] ?? [];
        $remove = $validated['remove'] ?? [];
        if (! $add && ! $update && ! $remove) {
            throw ValidationException::withMessages(['items' => 'There are no changes to save.']);
        }

        return DB::transaction(function () use ($id, $add, $update, $remove) {
            $order = Order::where('Order_ID', $id)->where('Waiter_User_ID', Auth::id())->lockForUpdate()->firstOrFail();
            $this->assertOpen($order);
            if ($update || $remove) {
                $this->assertPaymentsAreItemized($id);
            }

            // Apply each change and prepare its line on the kitchen ticket.
            $added = $corrected = [];
            foreach ($add as $item) {
                $added[] = $this->ticketLine($this->createOrderItem($id, $item), 'ADD-ON');
            }
            foreach ($update as $change) {
                $orderItem = $this->unpaidItem($id, $change['order_item_id']);
                $this->changeOrderItem($orderItem, $change);
                $corrected[] = $this->ticketLine($orderItem->fresh(), 'UPDATE');
            }
            foreach ($remove as $itemId) {
                $orderItem = $this->unpaidItem($id, $itemId);
                $corrected[] = $this->ticketLine($orderItem, 'CANCEL');
                $this->deleteOrderItem($orderItem);
            }
            $this->recalculateTotal($id);
            $this->closeIfSettled($order);

            // Choose the ticket title from what was changed.
            [$jobType, $title] = match (true) {
                $order->OrderStatus === 'Cancelled' => ['Correction', 'ORDER CANCELLED'],
                $added && $corrected => ['Update', 'ORDER UPDATE'],
                (bool) $added => ['Add-On', 'ADD-ON TICKET'],
                default => ['Correction', 'CORRECTION SLIP'],
            };
            $ticket = [
                'Title' => $title,
                'Subtitle' => "Order $id\n{$order->OrderType}".($order->OrderType === 'Dine-in' ? "\nTable ".($order->TableNumber ?? 'N/A') : ''),
                'Items' => [...$added, ...$corrected],
            ];
            PrintJob::create([
                'Print_ID' => Ids::make('print_job_id_seq', 'PRN', 5),
                'Order_ID' => $id,
                'JobType' => $jobType,
                'Title' => $ticket['Title'],
                'Subtitle' => $ticket['Subtitle'],
                'ItemsJson' => json_encode($ticket['Items']),
                'Printed' => false,
                'CreatedAt' => now(),
            ]);

            return response()->json(['OrderStatus' => $order->OrderStatus, 'Ticket' => $ticket]);
        });
    }

    // Stops when the order is already paid or cancelled.
    private function assertOpen(Order $order): void
    {
        if ($order->OrderStatus !== 'Open') {
            abort(409, $order->OrderStatus === 'Cancelled' ? 'This order has been cancelled.' : 'This order has already been paid.');
        }
    }

    // Stops when the kitchen marked the item as unavailable.
    private function assertAvailable(MenuItem $menuItem): void
    {
        if (! $menuItem->IsAvailable) {
            abort(422, "{$menuItem->ItemName} is no longer available. Remove it to continue.");
        }
    }

    // Finds an item of the order, and stops if it was already paid.
    private function unpaidItem(string $orderId, string $itemId): OrderItem
    {
        $orderItem = OrderItem::where('Order_ID', $orderId)->where('OrderItem_ID', $itemId)->firstOrFail();
        $this->assertUnpaidItem($orderItem);

        return $orderItem;
    }

    // Saves the new quantity, modifiers and remark of an item.
    private function changeOrderItem(OrderItem $orderItem, array $change): void
    {
        $menuItem = MenuItem::findOrFail($orderItem->MenuItem_ID);
        // What was already ordered may stay, but no more of it.
        if ($change['quantity'] > $orderItem->Quantity) {
            $this->assertAvailable($menuItem);
        }

        OrderItemModifier::where('OrderItem_ID', $orderItem->OrderItem_ID)->delete();
        $orderItem->update([
            'Quantity' => $change['quantity'],
            'Subtotal' => $this->assignModifiers($orderItem->OrderItem_ID, $menuItem, $change['quantity'], $change['modifier_ids'] ?? []),
            // A blank remark clears it; leaving the field out keeps it.
            'Remark' => array_key_exists('remark', $change) ? $change['remark'] : $orderItem->Remark,
        ]);
    }

    // Deletes an item together with its modifiers.
    private function deleteOrderItem(OrderItem $orderItem): void
    {
        OrderItemModifier::where('OrderItem_ID', $orderItem->OrderItem_ID)->delete();
        $orderItem->delete();
    }

    // No items left = cancelled. Something was paid and nothing is left to pay = paid.
    private function closeIfSettled(Order $order): void
    {
        $order->refresh();
        $paid = (float) Payment::where('Order_ID', $order->Order_ID)->sum('AmountPaid');

        if (! OrderItem::where('Order_ID', $order->Order_ID)->exists()) {
            $order->update(['OrderStatus' => 'Cancelled']);
        } elseif ($paid > 0 && round((float) $order->TotalAmount - $paid, 2) <= 0) {
            $order->update(['OrderStatus' => 'Paid']);
        }
    }

    // One line on the kitchen ticket. The label is ADD-ON, UPDATE or CANCEL.
    private function ticketLine(OrderItem $orderItem, string $label): array
    {
        $item = $this->orderItemWithModifiers($orderItem);

        return [
            'name' => $item['ItemName'],
            'category' => $item['Category'],
            'quantity' => $item['Quantity'],
            'modifiers' => $item['Modifiers']->pluck('ModifierName')->all(),
            'remark' => $item['Remark'],
            'label' => $label,
        ];
    }

    // Stops when the item is already part of a payment.
    private function assertUnpaidItem(OrderItem $item): void
    {
        if (PaymentItem::where('OrderItem_ID', $item->OrderItem_ID)->exists()) {
            abort(409, 'This item has already been included in a payment and cannot be removed.');
        }
    }

    // Stops when an earlier payment does not say which items it paid for.
    private function assertPaymentsAreItemized(string $orderId): void
    {
        $paymentIds = DB::table('Payment')->where('Order_ID', $orderId)->pluck('Payment_ID');
        $allocatedIds = DB::table('PaymentItem')->whereIn('Payment_ID', $paymentIds)->distinct()->pluck('Payment_ID');
        if ($paymentIds->diff($allocatedIds)->isNotEmpty()) {
            abort(409, 'This order has an earlier payment without an item breakdown, so its items cannot be edited.');
        }
    }

    // The order and all its items, in the format the app needs.
    private function orderWithItems(Order $order): array
    {
        $items = OrderItem::with(['menuItem.category', 'orderItemModifiers.modifier'])->where('Order_ID', $order->Order_ID)->get();

        return [
            ...$order->toArray(),
            'Items' => $items->map(fn ($item) => $this->orderItemWithModifiers($item)),
        ];
    }

    // One item with its name, category and modifiers, in the format the app needs.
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

    // Adds one item to an order that already exists.
    private function createOrderItem(string $orderId, array $item): OrderItem
    {
        $orderItemId = Ids::make('order_item_id_seq', 'OIT', 5);
        $menuItem = MenuItem::findOrFail($item['menu_item_id']);
        $this->assertAvailable($menuItem);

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

    // Adds up the items again and saves the new order total.
    private function recalculateTotal(string $orderId): void
    {
        $total = OrderItem::where('Order_ID', $orderId)->sum('Subtotal');
        Order::where('Order_ID', $orderId)->update(['TotalAmount' => $total]);
    }

}
