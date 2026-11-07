<?php

namespace App\Http\Controllers;

use App\Mail\ReceiptMail;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;

class ReceiptController extends Controller
{
    // Returns receipt data as JSON, optionally scoped to one payment.
    public function show(Request $request, string $orderId)
    {
        [$order, $items, $payment, $itemizedPayment] = $this->receiptData($orderId, $request->query('payment_id'));

        return response()->json([
            'order' => $order,
            'items' => $items->map(fn ($i) => [
                'OrderItem_ID' => $i->OrderItem_ID,
                'ItemName' => $i->menuItem->ItemName ?? null,
                'Quantity' => $i->Quantity,
                'Subtotal' => $i->Subtotal,
            ]),
            'payment' => $payment,
            'itemizedPayment' => $itemizedPayment,
        ]);
    }

    public function pdf(Request $request, string $orderId)
    {
        [$order, $items, $payment, $itemizedPayment] = $this->receiptData($orderId, $request->query('payment_id'));
        $pdf = Pdf::loadView('receipts.order', compact('order', 'items', 'payment', 'itemizedPayment'));

        return $pdf->stream("receipt-{$orderId}.pdf");
    }

    // Emails the receipt to the given address.
    public function email(Request $request, string $orderId)
    {
        $validated = $request->validate(['email' => 'required|email']);

        [$order, $items, $payment, $itemizedPayment] = $this->receiptData($orderId, $request->query('payment_id'));

        try {
            Mail::to($validated['email'])->send(new ReceiptMail($order, $items, $payment, $itemizedPayment));
        } catch (\Throwable $e) {
            report($e);

            return response()->json(['message' => 'Could not send the receipt email. Please try again.'], 502);
        }

        $payment?->update(['ReceiptEmailAddress' => $validated['email']]);

        return response()->json(['message' => 'Receipt Sent']);
    }

    private function receiptData(string $orderId, ?string $paymentId = null): array
    {
        $order = Order::where('Order_ID', $orderId)->where('Waiter_User_ID', Auth::id())->firstOrFail();
        $payment = $paymentId
            ? Payment::where('Order_ID', $orderId)->where('Payment_ID', $paymentId)->firstOrFail()
            : Payment::where('Order_ID', $orderId)->orderByDesc('PaymentDate')->orderByDesc('PaymentTime')->first();

        $payment?->load('itemAllocations.orderItem.menuItem');
        $itemizedPayment = $payment?->itemAllocations->isNotEmpty() ?? false;

        if ($itemizedPayment) {
            $items = $payment->itemAllocations->map(function ($allocation) {
                $item = clone $allocation->orderItem;
                $originalQuantity = (int) $item->Quantity;
                $quantityPaid = (int) $allocation->QuantityPaid;
                $item->setAttribute('Quantity', $quantityPaid);
                $item->setAttribute('Subtotal', round((float) $item->Subtotal / $originalQuantity * $quantityPaid, 2));
                return $item;
            });
        } else {
            $items = OrderItem::with('menuItem')->where('Order_ID', $orderId)->get();
        }

        return [$order, $items, $payment, $itemizedPayment];
    }
}
