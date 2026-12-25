<?php

namespace Tests\Feature\System;

use App\Mail\ReceiptMail;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Tests\SystemTestCase;

class ReceiptAndPrintJobSystemTest extends SystemTestCase
{
    /** Creates a 19.00 order (12.00 + 7.00) and pays it in full. */
    private function paidOrder(): array
    {
        $order = $this->createOrder([
            ['menu_item_id' => 'ITM001', 'quantity' => 1, 'modifier_ids' => ['MOD001']],
            ['menu_item_id' => 'ITM002', 'quantity' => 2],
        ]);

        $this->pay($order['Order_ID'], ['payment_method' => 'Cash', 'cash_received' => 20])->assertCreated();

        return $order;
    }

    // --------------------------------------------------------------- receipts

    public function test_receipt_returns_the_order_items_and_latest_payment(): void
    {
        $order = $this->paidOrder();

        $receipt = $this->apiAs($this->waiter)
            ->getJson("/api/orders/{$order['Order_ID']}/receipt")
            ->assertOk()
            ->json();

        $this->assertSame($order['Order_ID'], $receipt['order']['Order_ID']);
        $this->assertCount(2, $receipt['items']);
        $this->assertSame('Nasi Goreng', $receipt['items'][0]['ItemName']);
        $this->assertMoney(19.00, $receipt['payment']['AmountPaid']);
    }

    public function test_receipt_can_be_scoped_to_one_payment(): void
    {
        $order = $this->paidOrder();
        $orderId = $order['Order_ID'];
        $paymentId = DB::table('Payment')->where('Order_ID', $orderId)->value('Payment_ID');

        $this->apiAs($this->waiter)
            ->getJson("/api/orders/{$orderId}/receipt?payment_id={$paymentId}")
            ->assertOk()
            ->assertJsonPath('payment.Payment_ID', $paymentId);

        $this->apiAs($this->waiter)
            ->getJson("/api/orders/{$orderId}/receipt?payment_id=PAY99999")
            ->assertNotFound();
    }

    public function test_receipt_email_is_sent_and_saved_on_the_payment(): void
    {
        Mail::fake();
        $order = $this->paidOrder();

        $this->apiAs($this->waiter)
            ->postJson("/api/orders/{$order['Order_ID']}/receipt/email", ['email' => 'guest@example.com'])
            ->assertOk()
            ->assertJsonPath('message', 'Receipt Sent');

        Mail::assertSent(ReceiptMail::class, fn (ReceiptMail $mail) => $mail->hasTo('guest@example.com'));

        $this->assertDatabaseHas('Payment', [
            'Order_ID' => $order['Order_ID'],
            'ReceiptEmailAddress' => 'guest@example.com',
        ]);
    }

    public function test_receipt_email_rejects_an_invalid_address(): void
    {
        $order = $this->paidOrder();

        $this->apiAs($this->waiter)
            ->postJson("/api/orders/{$order['Order_ID']}/receipt/email", ['email' => 'not-an-email'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('email');
    }

    public function test_receipt_is_not_available_for_another_waiters_order(): void
    {
        $order = $this->paidOrder();
        $orderId = $order['Order_ID'];

        $this->apiAs($this->otherWaiter)->getJson("/api/orders/{$orderId}/receipt")->assertNotFound();
        $this->apiAs($this->otherWaiter)->postJson("/api/orders/{$orderId}/receipt/email", ['email' => 'guest@example.com'])->assertNotFound();
    }

    // ------------------------------------------------------------- print jobs

    public function test_waiter_queues_a_ticket_and_kitchen_prints_it(): void
    {
        $order = $this->createOrder([['menu_item_id' => 'ITM001', 'quantity' => 2]]);

        $job = $this->apiAs($this->waiter)
            ->postJson('/api/print-jobs', [
                'order_id' => $order['Order_ID'],
                'job_type' => 'New Order',
                'title' => 'Order '.$order['Order_ID'],
                'subtitle' => 'Table 1',
                'items' => [
                    ['name' => 'Nasi Goreng', 'quantity' => 2, 'modifiers' => ['Extra Egg'], 'remark' => 'Less spicy'],
                ],
            ])
            ->assertCreated()
            ->json();

        $this->assertMatchesRegularExpression('/^PRN\d{5}$/', $job['Print_ID']);
        $this->assertSame('Nasi Goreng', $job['Items'][0]['name']);
        $this->assertSame('Less spicy', $job['Items'][0]['remark']);

        $pending = $this->apiAs($this->kitchen)->getJson('/api/print-jobs/pending')->assertOk()->json();
        $this->assertCount(1, $pending);
        $this->assertSame($job['Print_ID'], $pending[0]['Print_ID']);

        $this->apiAs($this->kitchen)
            ->postJson("/api/print-jobs/{$job['Print_ID']}/mark-printed")
            ->assertOk();

        $this->assertDatabaseHas('PrintJob', ['Print_ID' => $job['Print_ID'], 'Printed' => true]);
        $this->assertNotNull(DB::table('PrintJob')->where('Print_ID', $job['Print_ID'])->value('PrintedAt'));

        $this->apiAs($this->kitchen)->getJson('/api/print-jobs/pending')->assertJsonCount(0);
    }

    public function test_kitchen_ticket_carries_the_order_remark(): void
    {
        $order = $this->createOrder([['menu_item_id' => 'ITM001', 'quantity' => 1]], ['special_remark' => 'Bungkus asing']);
        $this->assertDatabaseHas('Order', ['Order_ID' => $order['Order_ID'], 'SpecialRemark' => 'Bungkus asing']);
        $this->apiAs($this->waiter)->getJson('/api/orders/'.$order['Order_ID'])->assertJsonPath('SpecialRemark', 'Bungkus asing');

        foreach (['New Order', 'Reprint', 'Add-On'] as $type) {
            $this->apiAs($this->waiter)->postJson('/api/print-jobs', [
                'order_id' => $order['Order_ID'], 'job_type' => $type, 'title' => $type, 'items' => [['name' => 'Nasi Goreng', 'quantity' => 1]],
            ])->assertCreated();
        }
        // Tickets with only the changes do not repeat it.
        $jobs = $this->apiAs($this->kitchen)->getJson('/api/print-jobs/pending')->assertOk()->json();
        $this->assertEquals(['New Order' => 'Bungkus asing', 'Reprint' => 'Bungkus asing', 'Add-On' => null], array_column($jobs, 'Remark', 'JobType'));
    }

    public function test_print_job_payload_is_validated(): void
    {
        $order = $this->createOrder([['menu_item_id' => 'ITM001', 'quantity' => 1]]);

        $this->apiAs($this->waiter)
            ->postJson('/api/print-jobs', ['order_id' => $order['Order_ID'], 'job_type' => 'New Order', 'title' => 'x', 'items' => []])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('items');

        $this->apiAs($this->waiter)
            ->postJson('/api/print-jobs', [
                'order_id' => $order['Order_ID'],
                'job_type' => 'Something Else',
                'title' => 'x',
                'items' => [['name' => 'Nasi Goreng', 'quantity' => 1]],
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('job_type');
    }

    public function test_a_waiter_cannot_queue_a_ticket_for_another_waiters_order(): void
    {
        $order = $this->createOrder([['menu_item_id' => 'ITM001', 'quantity' => 1]]);

        $this->apiAs($this->otherWaiter)
            ->postJson('/api/print-jobs', [
                'order_id' => $order['Order_ID'],
                'job_type' => 'New Order',
                'title' => 'x',
                'items' => [['name' => 'Nasi Goreng', 'quantity' => 1]],
            ])
            ->assertNotFound();

        $this->assertSame(0, DB::table('PrintJob')->count());
    }

    public function test_marking_an_unknown_print_job_returns_not_found(): void
    {
        $this->apiAs($this->kitchen)
            ->postJson('/api/print-jobs/PRN99999/mark-printed')
            ->assertNotFound();
    }
}
