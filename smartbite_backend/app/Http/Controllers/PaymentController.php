<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\PaymentItem;
use App\Support\Ids;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

// Records payments for the waiter app: the full bill, or a split bill paid item by item.
class PaymentController extends Controller
{
    // Returns the order summary and remaining balance due.
    public function show(string $orderId)
    {
        $order = Order::where('Order_ID', $orderId)->where('Waiter_User_ID', Auth::id())->firstOrFail();
        $items = OrderItem::with('menuItem')->where('Order_ID', $orderId)->get();
        $payments = Payment::where('Order_ID', $orderId)->get();
        $totalPaid = (float) $payments->sum('AmountPaid');
        $allocatedPayments = PaymentItem::whereIn('Payment_ID', $payments->pluck('Payment_ID'))
            ->distinct()->pluck('Payment_ID');
        $hasUnallocatedPayments = $payments->pluck('Payment_ID')->diff($allocatedPayments)->isNotEmpty();
        $paidQuantities = PaymentItem::whereIn('Payment_ID', $payments->pluck('Payment_ID'))
            ->selectRaw('"OrderItem_ID", SUM("QuantityPaid") as paid_quantity')
            ->groupBy('OrderItem_ID')->pluck('paid_quantity', 'OrderItem_ID');

        return response()->json([
            'Order_ID' => $order->Order_ID,
            'OrderStatus' => $order->OrderStatus,
            'TotalAmount' => $order->TotalAmount,
            'AlreadyPaid' => $totalPaid,
            'RemainingBalance' => max(round((float) $order->TotalAmount - $totalPaid, 2), 0),
            'HasUnallocatedPayments' => $hasUnallocatedPayments,
            'Items' => $items->map(fn ($i) => [
                'OrderItem_ID' => $i->OrderItem_ID,
                'MenuItem_ID' => $i->MenuItem_ID,
                'ItemName' => $i->menuItem->ItemName ?? null,
                'Quantity' => $i->Quantity,
                'Subtotal' => $i->Subtotal,
                'PaidQuantity' => (int) ($paidQuantities[$i->OrderItem_ID] ?? 0),
                'RemainingQuantity' => max((int) $i->Quantity - (int) ($paidQuantities[$i->OrderItem_ID] ?? 0), 0),
            ]),
        ]);
    }

    // Lists payments already recorded against this order.
    public function index(string $orderId)
    {
        Order::where('Order_ID', $orderId)->where('Waiter_User_ID', Auth::id())->firstOrFail();
        $payments = Payment::with('itemAllocations.orderItem.menuItem')
            ->where('Order_ID', $orderId)->orderBy('PaymentDate')->orderBy('PaymentTime')->get();

        return response()->json($payments->map(fn ($payment) => [
            ...$payment->toArray(),
            'Items' => $payment->itemAllocations->map(fn ($allocation) => [
                'OrderItem_ID' => $allocation->OrderItem_ID,
                'ItemName' => $allocation->orderItem->menuItem->ItemName ?? null,
                'QuantityPaid' => (int) $allocation->QuantityPaid,
            ]),
        ]));
    }

    // Records a full or split payment against an Open order.
    public function store(Request $request, string $orderId)
    {
        $validated = $request->validate([
            'payment_method' => 'required|in:Cash,QR Pay',
            'items' => 'nullable|array',
            'items.*.order_item_id' => 'required_with:items|exists:OrderItem,OrderItem_ID|distinct',
            'items.*.quantity' => 'required_with:items|integer|min:1',
            'cash_received' => 'required_if:payment_method,Cash|nullable|numeric|min:0',
        ]);

        // Lock the order row to prevent double-collecting on concurrent payment requests.
        return DB::transaction(function () use ($orderId, $validated) {
            $order = Order::where('Order_ID', $orderId)
                ->where('Waiter_User_ID', Auth::id())
                ->lockForUpdate()
                ->firstOrFail();

            if ($order->OrderStatus !== 'Open') {
                abort(409, $order->OrderStatus === 'Cancelled' ? 'This order has been cancelled.' : 'This order has already been paid.');
            }

            $totalPaid = (float) Payment::where('Order_ID', $orderId)->sum('AmountPaid');
            $remaining = round((float) $order->TotalAmount - $totalPaid, 2);

            // RM0 is allowed, so an order with only free items can be closed too.
            if ($remaining < 0) {
                abort(409, 'This order has no outstanding balance.');
            }

            // A split bill needs to know which items the earlier payments covered.
            $selections = $validated['items'] ?? [];
            $existingPaymentIds = Payment::where('Order_ID', $orderId)->pluck('Payment_ID');
            $allocatedPaymentIds = PaymentItem::whereIn('Payment_ID', $existingPaymentIds)->distinct()->pluck('Payment_ID');
            $hasUnallocatedPayments = $existingPaymentIds->diff($allocatedPaymentIds)->isNotEmpty();
            if ($selections && $hasUnallocatedPayments) {
                abort(409, 'An earlier payment on this order has no item breakdown. Pay the remaining balance in full to finish this order.');
            }

            $paidQuantities = PaymentItem::whereIn('Payment_ID', $existingPaymentIds)
                ->selectRaw('"OrderItem_ID", SUM("QuantityPaid") as paid_quantity')
                ->groupBy('OrderItem_ID')->pluck('paid_quantity', 'OrderItem_ID');
            // How many of each item are still unpaid.
            $outstanding = [];
            foreach (OrderItem::where('Order_ID', $orderId)->get() as $item) {
                $outstanding[$item->OrderItem_ID] = max((int) $item->Quantity - (int) ($paidQuantities[$item->OrderItem_ID] ?? 0), 0);
            }

            // Split bill: add up the chosen items. Full bill: take everything that is still unpaid.
            if ($selections) {
                $amount = 0.0;
                foreach ($selections as $selection) {
                    $orderItem = OrderItem::where('Order_ID', $orderId)
                        ->where('OrderItem_ID', $selection['order_item_id'])->firstOrFail();

                    if ($selection['quantity'] > ($outstanding[$orderItem->OrderItem_ID] ?? 0)) {
                        abort(422, "Selected quantity for {$selection['order_item_id']} exceeds the unpaid quantity.");
                    }

                    $unitPrice = $orderItem->Quantity > 0 ? ((float) $orderItem->Subtotal / $orderItem->Quantity) : 0;
                    $amount += $unitPrice * $selection['quantity'];
                }
                $amount = round($amount, 2);
            } else {
                $amount = $remaining;
                if (! $hasUnallocatedPayments) {
                    foreach ($outstanding as $itemId => $quantity) {
                        if ($quantity > 0) {
                            $selections[] = ['order_item_id' => $itemId, 'quantity' => $quantity];
                        }
                    }
                }
            }

            if ($amount > $remaining + 0.01) {
                abort(422, 'Amount exceeds the outstanding balance.');
            }

            $changeGiven = 0;
            if ($validated['payment_method'] === 'Cash') {
                $cashReceived = (float) $validated['cash_received'];

                // The cash must cover the amount. The rest is the change.
                if ($cashReceived < $amount) {
                    abort(422, 'Insufficient Cash Amount');
                }

                $changeGiven = round($cashReceived - $amount, 2);
            }

            $now = now();
            $payment = Payment::create([
                'Payment_ID' => Ids::make('payment_id_seq', 'PAY', 5),
                'Order_ID' => $orderId,
                'PaymentMethod' => $validated['payment_method'],
                'AmountPaid' => $amount,
                'ChangeGiven' => $changeGiven,
                'PaymentDate' => $now->toDateString(),
                'PaymentTime' => $now->toTimeString(),
            ]);

            foreach ($selections as $selection) {
                PaymentItem::create([
                    'Payment_ID' => $payment->Payment_ID,
                    'OrderItem_ID' => $selection['order_item_id'],
                    'QuantityPaid' => $selection['quantity'],
                ]);
            }

            $newRemaining = round($remaining - $amount, 2);
            if ($newRemaining <= 0.01) {
                $order->update(['OrderStatus' => 'Paid']);
            }

            return response()->json([
                'Payment' => $payment,
                'RemainingBalance' => max($newRemaining, 0),
                'OrderStatus' => $order->fresh()->OrderStatus,
            ], 201);
        });
    }

}
