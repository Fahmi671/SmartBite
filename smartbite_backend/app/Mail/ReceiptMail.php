<?php

namespace App\Mail;

use App\Models\Order;
use App\Models\Payment;
use Illuminate\Bus\Queueable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ReceiptMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Order $order,
        public Collection $items,
        public ?Payment $payment,
        public bool $itemizedPayment,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Your SmartBite Receipt — Order '.$this->order->Order_ID,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.receipt',
            with: [
                'order' => $this->order,
                'items' => $this->items,
                'payment' => $this->payment,
                'itemizedPayment' => $this->itemizedPayment,
            ],
        );
    }
}
