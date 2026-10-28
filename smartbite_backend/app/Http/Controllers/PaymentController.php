<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class PaymentController extends Controller
{
    // Returns the order summary and remaining balance due.
    public function show(string $orderId)
    {
        $order = Order::where('Order_ID', $orderId)->where('Waiter_User_ID', Auth::id())->firstOrFail();
        $items = OrderItem::with('menuItem')->where('Order_ID', $orderId)->get();
        $totalPaid = (float) Payment::where('Order_ID', $orderId)->sum('AmountPaid');

        return response()->json([
            'Order_ID' => $order->Order_ID,
            'OrderStatus' => $order->OrderStatus,
            'TotalAmount' => $order->TotalAmount,
            'AlreadyPaid' => $totalPaid,
            'RemainingBalance' => max(round((float) $order->TotalAmount - $totalPaid, 2), 0),
            'Items' => $items->map(fn ($i) => [
                'OrderItem_ID' => $i->OrderItem_ID,
                'MenuItem_ID' => $i->MenuItem_ID,
                'ItemName' => $i->menuItem->ItemName ?? null,
                'Quantity' => $i->Quantity,
                'Subtotal' => $i->Subtotal,
            ]),
        ]);
    }

    // Lists payments already recorded against this order.
    public function index(string $orderId)
    {
        Order::where('Order_ID', $orderId)->where('Waiter_User_ID', Auth::id())->firstOrFail();
        $payments = Payment::where('Order_ID', $orderId)->orderBy('PaymentDate')->orderBy('PaymentTime')->get();

        return response()->json($payments);
    }

    // Records a full or split payment against an Open order.
    public function store(Request $request, string $orderId)
    {
        $validated = $request->validate([
            'payment_method' => 'required|in:Cash,QR Pay',
            'items' => 'nullable|array',
            'items.*.order_item_id' => 'required_with:items|exists:OrderItem,OrderItem_ID',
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
                abort(409, 'This order has already been paid.');
            }

            $totalPaid = (float) Payment::where('Order_ID', $orderId)->sum('AmountPaid');
            $remaining = round((float) $order->TotalAmount - $totalPaid, 2);

            if ($remaining <= 0) {
                abort(409, 'This order has no outstanding balance.');
            }

            if (! empty($validated['items'])) {
                $amount = 0.0;
                foreach ($validated['items'] as $selection) {
                    $orderItem = OrderItem::where('Order_ID', $orderId)
                        ->where('OrderItem_ID', $selection['order_item_id'])->firstOrFail();

                    if ($selection['quantity'] > $orderItem->Quantity) {
                        abort(422, "Selected quantity for {$selection['order_item_id']} exceeds the ordered quantity.");
                    }

                    $unitPrice = $orderItem->Quantity > 0 ? ((float) $orderItem->Subtotal / $orderItem->Quantity) : 0;
                    $amount += $unitPrice * $selection['quantity'];
                }
                $amount = round($amount, 2);
            } else {
                $amount = $remaining;
            }

            if ($amount > $remaining + 0.01) {
                abort(422, 'Amount exceeds the outstanding balance.');
            }

            $changeGiven = 0;
            if ($validated['payment_method'] === 'Cash') {
                $cashReceived = (float) $validated['cash_received'];

                // E1: Insufficient Cash Amount
                if ($cashReceived < $amount) {
                    abort(422, 'Insufficient Cash Amount');
                }

                $changeGiven = round($cashReceived - $amount, 2);
            }

            $now = now();
            $payment = Payment::create([
                'Payment_ID' => $this->nextPaymentId(),
                'Order_ID' => $orderId,
                'PaymentMethod' => $validated['payment_method'],
                'AmountPaid' => $amount,
                'ChangeGiven' => $changeGiven,
                'PaymentDate' => $now->toDateString(),
                'PaymentTime' => $now->toTimeString(),
            ]);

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

    private function nextPaymentId(): string
    {
        $number = DB::table('Payment')
            ->whereRaw('"Payment_ID" ~ ?', ['^PAY[0-9]+$'])
            ->selectRaw(
                'MAX(CAST(SUBSTRING("Payment_ID" FROM 4) AS BIGINT)) AS max_id'
            )
            ->value('max_id');

        $nextNumber = ($number ?? 0) + 1;

        return 'PAY' . str_pad(
            (string) $nextNumber,
            5,
            '0',
            STR_PAD_LEFT
        );
    }
}
