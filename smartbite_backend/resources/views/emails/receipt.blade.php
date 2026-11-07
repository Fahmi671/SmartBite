<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
</head>
<body style="margin:0; padding:24px 12px; background:#f3f4f2; font-family:-apple-system,Helvetica,Arial,sans-serif;">
    <table role="presentation" width="100%" style="max-width:420px; margin:0 auto; border-collapse:collapse;">
        <tr>
            <td style="background:#ffffff; border-radius:16px; padding:32px 28px; text-align:center;">

                <div style="font-size:18px; font-weight:bold; color:#1a2e22;">SmartBite</div>
                <div style="font-size:12px; color:#8a8f8b; margin-top:4px;">
                    Order {{ $order->Order_ID }} &middot; {{ $order->OrderType }}
                    @if ($order->TableNumber) &middot; Table {{ $order->TableNumber }} @endif
                </div>

                {{-- Amount actually paid this transaction, falling back to order total. --}}
                <div style="margin:28px 0 4px; color:#8a8f8b; font-size:13px;">Total Paid</div>
                <div style="font-size:40px; font-weight:bold; color:#1a2e22;">
                    <span style="font-size:20px; vertical-align:top; position:relative; top:8px;">RM</span>{{ number_format($payment->AmountPaid ?? $order->TotalAmount, 2) }}
                </div>

                <table role="presentation" width="100%" style="border-collapse:collapse; margin-top:28px; text-align:left;">
                    @foreach ($items as $item)
                        <tr>
                            <td style="padding:8px 0; border-bottom:1px solid #eef0ed; font-size:14px; color:#1a2e22;">
                                {{ $item->menuItem->ItemName ?? $item->MenuItem_ID }}
                                @if ($item->Quantity > 1) &times; {{ $item->Quantity }} @endif
                                @if ($item->Quantity > 1)
                                    <div style="font-size:12px; color:#8a8f8b;">(RM {{ number_format($item->Subtotal / $item->Quantity, 2) }} ea.)</div>
                                @endif
                            </td>
                            <td style="padding:8px 0; border-bottom:1px solid #eef0ed; font-size:14px; color:#1a2e22; text-align:right; white-space:nowrap;">
                                RM {{ number_format($item->Subtotal, 2) }}
                            </td>
                        </tr>
                    @endforeach
                    <tr>
                        <td style="padding:12px 0 0; font-size:15px; font-weight:bold; color:#1a2e22;">{{ $itemizedPayment ? 'Paid this payment' : 'Order total' }}</td>
                        <td style="padding:12px 0 0; font-size:15px; font-weight:bold; color:#1a2e22; text-align:right;">RM {{ number_format($itemizedPayment && $payment ? $payment->AmountPaid : $order->TotalAmount, 2) }}</td>
                    </tr>
                </table>

                @if ($payment)
                    <table role="presentation" width="100%" style="border-collapse:collapse; margin-top:20px; padding-top:16px; border-top:1px dashed #d7dbd3; text-align:left;">
                        <tr>
                            <td style="font-size:13px; color:#1a2e22;">{{ $payment->PaymentMethod }}</td>
                            <td style="font-size:13px; color:#8a8f8b; text-align:right;">{{ \Illuminate\Support\Carbon::parse($payment->PaymentDate)->format('d/m/Y') }}, {{ \Illuminate\Support\Carbon::parse($payment->PaymentTime)->format('H:i') }}</td>
                        </tr>
                        @if ($payment->PaymentMethod === 'Cash')
                            <tr>
                                <td colspan="2" style="font-size:12px; color:#8a8f8b; padding-top:4px;">Change given: RM {{ number_format($payment->ChangeGiven, 2) }}</td>
                            </tr>
                        @endif
                    </table>
                @endif

                <div style="margin-top:28px; font-size:12px; color:#8a8f8b;">Thanks for dining with SmartBite!</div>
            </td>
        </tr>
    </table>
</body>
</html>
