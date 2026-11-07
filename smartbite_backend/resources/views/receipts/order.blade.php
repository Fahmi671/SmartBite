<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <style>
        body {
            font-family: sans-serif;
            color: #1a2e22;
            font-size: 13px;
        }
        h1 {
            color: #166534;
            font-size: 22px;
            margin-bottom: 0;
        }
        .muted {
            color: #5f6b62;
            font-size: 11px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 16px;
        }
        th, td {
            text-align: left;
            padding: 6px 0;
            border-bottom: 1px solid #e4e8df;
        }
        th:last-child, td:last-child {
            text-align: right;
        }
        .total-row td {
            font-weight: bold;
            font-size: 15px;
            border-top: 2px solid #166534;
            border-bottom: none;
        }
        .info-row td {
            border-bottom: none;
            padding: 2px 0;
        }
    </style>
</head>
<body>
    <h1>SmartBite</h1>
    <p class="muted">Order {{ $order->Order_ID }} &middot; Table {{ $order->TableNumber ?? '-' }} &middot; {{ $order->OrderDate }} {{ $order->OrderTime }}</p>

    <table>
        <thead>
            <tr><th>Item</th><th>Qty</th><th>Amount (RM)</th></tr>
        </thead>
        <tbody>
            @foreach ($items as $item)
                <tr>
                    <td>{{ $item->menuItem->ItemName ?? $item->MenuItem_ID }}</td>
                    <td>{{ $item->Quantity }}</td>
                    <td>{{ number_format($item->Subtotal, 2) }}</td>
                </tr>
            @endforeach
            <tr class="total-row">
                <td colspan="2">{{ $itemizedPayment ? 'Paid this payment' : 'Order total' }}</td>
                <td>RM {{ number_format($itemizedPayment && $payment ? $payment->AmountPaid : $order->TotalAmount, 2) }}</td>
            </tr>
        </tbody>
    </table>

    @if ($payment)
        <table style="margin-top: 24px;">
            <tr class="info-row"><td>Paid by</td><td style="text-align:right;">{{ $payment->PaymentMethod }}</td></tr>
            <tr class="info-row"><td>Amount</td><td style="text-align:right;">RM {{ number_format($payment->AmountPaid, 2) }}</td></tr>
            @if ($payment->PaymentMethod === 'Cash')
                <tr class="info-row"><td>Change</td><td style="text-align:right;">RM {{ number_format($payment->ChangeGiven, 2) }}</td></tr>
            @endif
            <tr class="info-row"><td>Date/Time</td><td style="text-align:right;">{{ $payment->PaymentDate }} {{ $payment->PaymentTime }}</td></tr>
        </table>
    @endif
</body>
</html>
