<?php

namespace Tests\Feature\System;

use Illuminate\Support\Facades\DB;
use Tests\SystemTestCase;

class OrderAndPaymentSystemTest extends SystemTestCase
{
    // -------------------------------------------------------------- creation

    public function test_waiter_can_create_an_order_with_modifiers_and_correct_total(): void
    {
        $order = $this->createOrder([
            ['menu_item_id' => 'ITM001', 'quantity' => 2, 'modifier_ids' => ['MOD001'], 'remark' => 'Less spicy'],
            ['menu_item_id' => 'ITM002', 'quantity' => 1],
        ]);

        $this->assertMatchesRegularExpression('/^ORD\d{5}$/', $order['Order_ID']);
        $this->assertSame('Open', $order['OrderStatus']);
        $this->assertSame('Dine-in', $order['OrderType']);
        $this->assertSame(1, $order['TableNumber']);
        // (10.00 + 2.00) * 2 + 3.50
        $this->assertMoney(27.50, $order['TotalAmount']);

        $this->assertCount(2, $order['Items']);
        $this->assertMoney(24.00, $order['Items'][0]['Subtotal']);
        $this->assertSame('Extra Egg', $order['Items'][0]['Modifiers'][0]['ModifierName']);

        $this->assertDatabaseHas('Order', ['Order_ID' => $order['Order_ID'], 'TotalAmount' => 27.50]);
        $this->assertDatabaseHas('OrderItem', ['Order_ID' => $order['Order_ID'], 'MenuItem_ID' => 'ITM001', 'Quantity' => 2, 'Subtotal' => 24.00]);
        $this->assertDatabaseHas('OrderItemModifier', ['Modifier_ID' => 'MOD001', 'PriceDifference' => 2.00]);
        $this->assertDatabaseHas('OrderItem', ['OrderItem_ID' => $order['Items'][0]['OrderItem_ID'], 'Remark' => 'Less spicy']);
    }

    public function test_order_creation_rejects_bad_input(): void
    {
        $this->apiAs($this->waiter)
            ->postJson('/api/orders', ['order_type' => 'Dine-in', 'items' => []])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('items');

        $this->apiAs($this->waiter)
            ->postJson('/api/orders', ['order_type' => 'Eat-in', 'items' => [['menu_item_id' => 'ITM001', 'quantity' => 1]]])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('order_type');

        $this->apiAs($this->waiter)
            ->postJson('/api/orders', ['order_type' => 'Takeaway', 'items' => [['menu_item_id' => 'ITM999', 'quantity' => 1]]])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('items');

        $this->apiAs($this->waiter)
            ->postJson('/api/orders', ['order_type' => 'Takeaway', 'items' => [['menu_item_id' => 'ITM001', 'quantity' => 0]]])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('items.0.quantity');
    }

    public function test_modifier_must_be_offered_for_the_menu_item(): void
    {
        // MOD001 is attached to ITM001 only, not ITM002.
        $this->apiAs($this->waiter)
            ->postJson('/api/orders', [
                'order_type' => 'Takeaway',
                'items' => [['menu_item_id' => 'ITM002', 'quantity' => 1, 'modifier_ids' => ['MOD001']]],
            ])
            ->assertUnprocessable();

        $this->assertSame(0, DB::table('Order')->count());
    }

    // ------------------------------------------------------- editing an order

    public function test_adding_an_item_recalculates_the_order_total(): void
    {
        $order = $this->createOrder([['menu_item_id' => 'ITM001', 'quantity' => 1]]);
        $orderId = $order['Order_ID'];

        $this->changes($orderId, ['add' => [['menu_item_id' => 'ITM002', 'quantity' => 2]]])->assertOk();

        $this->apiAs($this->waiter)
            ->getJson("/api/orders/{$orderId}")
            ->assertOk()
            ->assertJsonPath('TotalAmount', '17.00')
            ->assertJsonPath('Items.1.Subtotal', '7.00')
            ->assertJsonCount(2, 'Items');
    }

    public function test_updating_an_item_changes_quantity_modifiers_and_total(): void
    {
        $order = $this->createOrder([['menu_item_id' => 'ITM001', 'quantity' => 1]]);
        $orderId = $order['Order_ID'];
        $itemId = $order['Items'][0]['OrderItem_ID'];

        $this->changes($orderId, ['update' => [['order_item_id' => $itemId, 'quantity' => 3, 'modifier_ids' => ['MOD001']]]])
            ->assertOk();

        $this->apiAs($this->waiter)
            ->getJson("/api/orders/{$orderId}")
            ->assertJsonPath('TotalAmount', '36.00');

        $this->assertSame(1, DB::table('OrderItemModifier')->where('OrderItem_ID', $itemId)->count());
    }

    public function test_removing_an_item_recalculates_the_total(): void
    {
        $order = $this->createOrder([
            ['menu_item_id' => 'ITM001', 'quantity' => 1],
            ['menu_item_id' => 'ITM002', 'quantity' => 1],
        ]);
        $orderId = $order['Order_ID'];

        $this->changes($orderId, ['remove' => [$order['Items'][0]['OrderItem_ID']]])->assertOk();

        $this->apiAs($this->waiter)
            ->getJson("/api/orders/{$orderId}")
            ->assertJsonPath('TotalAmount', '3.50')
            ->assertJsonCount(1, 'Items');
    }

    public function test_removing_the_last_item_cancels_the_order(): void
    {
        $order = $this->createOrder([['menu_item_id' => 'ITM001', 'quantity' => 1]]);
        $orderId = $order['Order_ID'];

        $this->changes($orderId, ['remove' => [$order['Items'][0]['OrderItem_ID']]])->assertOk();

        $this->assertDatabaseHas('Order', ['Order_ID' => $orderId, 'OrderStatus' => 'Cancelled']);
    }

    private function changes(string $orderId, array $changes): \Illuminate\Testing\TestResponse
    {
        return $this->apiAs($this->waiter)->postJson("/api/orders/$orderId/changes", $changes);
    }

    public function test_a_new_order_that_fails_leaves_nothing_behind(): void
    {
        $this->apiAs($this->waiter)->postJson('/api/orders', [
            'order_type' => 'Takeaway', 'items' => [['menu_item_id' => 'ITM001', 'quantity' => 2000000000]], // too big to store
        ])->assertStatus(500);
        $this->assertSame([0, 0], [DB::table('Order')->count(), DB::table('OrderItem')->count()]);
    }

    public function test_manager_receipt_lists_only_the_items_of_each_payment(): void
    {
        $order = $this->createOrder([['menu_item_id' => 'ITM001', 'quantity' => 2], ['menu_item_id' => 'ITM002', 'quantity' => 1]]);
        $this->pay($order['Order_ID'], ['payment_method' => 'QR Pay', 'items' => [['order_item_id' => $order['Items'][0]['OrderItem_ID'], 'quantity' => 1]]])->assertCreated();
        \Illuminate\Support\Carbon::setTestNow(now()->addMinute());
        $this->pay($order['Order_ID'], ['payment_method' => 'QR Pay'])->assertCreated();

        $payments = fn () => $this->actingAs($this->manager)->get('/analytics?category=history')->assertOk()->viewData('orderHistory')[0]['payments']->sortBy('amount')->values();
        $lines = fn ($payment) => collect($payment['items'])->map(fn ($i) => "{$i['qty']}x {$i['name']} {$i['price']}")->all();
        [$first, $second] = $payments();
        $this->assertSame(['1x Nasi Goreng 10'], $lines($first));
        $this->assertSame(['1x Nasi Goreng 10', '1x Teh Tarik 3.5'], $lines($second));
        $this->assertTrue($first['itemized']);

        DB::table('PaymentItem')->delete(); // older payments have no breakdown
        $this->assertSame(['2x Nasi Goreng 10', '1x Teh Tarik 3.5'], $lines($payments()[0]));
        $this->assertFalse($payments()[0]['itemized']);
    }

    public function test_table_number_must_be_real(): void
    {
        $order = fn (array $fields) => $this->apiAs($this->waiter)->postJson('/api/orders', $fields + ['items' => [['menu_item_id' => 'ITM001', 'quantity' => 1]]]);
        foreach ([null, 0, -3, 1.5, 'A2', 99999999999] as $table) {
            $order(['order_type' => 'Dine-in', 'table_number' => $table])->assertUnprocessable()->assertJsonValidationErrors('table_number');
        }
        $order(['order_type' => 'Dine-in', 'table_number' => 12])->assertCreated();
        $order(['order_type' => 'Takeaway', 'table_number' => null])->assertCreated();
    }

    public function test_changes_are_saved_together_with_one_kitchen_ticket(): void
    {
        $order = $this->createOrder([['menu_item_id' => 'ITM001', 'quantity' => 1], ['menu_item_id' => 'ITM002', 'quantity' => 1]]);
        [$nasi, $teh] = array_column($order['Items'], 'OrderItem_ID');

        $ticket = $this->changes($order['Order_ID'], [
            'add' => [['menu_item_id' => 'ITM002', 'quantity' => 3, 'modifier_ids' => ['MOD002'], 'remark' => 'hot']],
            'update' => [['order_item_id' => $nasi, 'quantity' => 2, 'modifier_ids' => ['MOD001']]],
            'remove' => [$teh],
        ])->assertOk()->assertJsonPath('OrderStatus', 'Open')->json('Ticket');

        $this->assertSame('ORDER UPDATE', $ticket['Title']);
        $this->assertSame("Order {$order['Order_ID']}\nDine-in\nTable 1", $ticket['Subtitle']);
        $this->assertSame(['ADD-ON', 'UPDATE', 'CANCEL'], array_column($ticket['Items'], 'label'));
        $this->assertSame(['Extra Egg'], $ticket['Items'][1]['modifiers']);
        $this->assertDatabaseHas('Order', ['Order_ID' => $order['Order_ID'], 'TotalAmount' => 34.5]); // 2 x 12 + 3 x 3.50
        $jobs = $this->apiAs($this->kitchen)->getJson('/api/print-jobs/pending')->json();
        $this->assertCount(1, $jobs);
        $this->assertSame($ticket['Items'], $jobs[0]['Items']);
    }

    public function test_a_failed_change_leaves_the_order_and_kitchen_untouched(): void
    {
        $order = $this->createOrder([['menu_item_id' => 'ITM001', 'quantity' => 1]]);
        $item = $order['Items'][0]['OrderItem_ID'];
        $this->changes($order['Order_ID'], [
            'remove' => [$item],
            'add' => [['menu_item_id' => 'ITM002', 'quantity' => 1], ['menu_item_id' => 'ITM003', 'quantity' => 1]],
        ])->assertUnprocessable()->assertJsonPath('message', 'Soup of the Day is no longer available. Remove it to continue.');
        $this->changes($order['Order_ID'], [])->assertUnprocessable();

        $this->assertSame(1, DB::table('OrderItem')->count());
        $this->assertSame(0, DB::table('PrintJob')->count());
        $this->assertDatabaseHas('Order', ['Order_ID' => $order['Order_ID'], 'OrderStatus' => 'Open', 'TotalAmount' => 10]);
        $this->apiAs($this->otherWaiter)->postJson("/api/orders/{$order['Order_ID']}/changes", ['remove' => [$item]])->assertNotFound();
    }

    public function test_removing_everything_cancels_the_order_and_tells_the_kitchen(): void
    {
        $order = $this->createOrder([['menu_item_id' => 'ITM001', 'quantity' => 1]]);
        $this->changes($order['Order_ID'], ['remove' => [$order['Items'][0]['OrderItem_ID']]])
            ->assertOk()->assertJsonPath('OrderStatus', 'Cancelled')->assertJsonPath('Ticket.Title', 'ORDER CANCELLED');
        $this->changes($order['Order_ID'], ['add' => [['menu_item_id' => 'ITM001', 'quantity' => 1]]])
            ->assertConflict()->assertJsonPath('message', 'This order has been cancelled.');

        $report = $this->actingAs($this->manager)->get('/analytics?category=history')->assertOk()->assertSee('Cancelled');
        $this->assertSame(0, $report->viewData('dineInCount'));
    }

    public function test_order_closes_when_the_unpaid_items_are_removed(): void
    {
        $order = $this->createOrder([['menu_item_id' => 'ITM001', 'quantity' => 1], ['menu_item_id' => 'ITM002', 'quantity' => 1]]);
        [$nasi, $teh] = array_column($order['Items'], 'OrderItem_ID');
        $this->pay($order['Order_ID'], ['payment_method' => 'QR Pay', 'items' => [['order_item_id' => $nasi, 'quantity' => 1]]])->assertCreated();

        $this->changes($order['Order_ID'], ['remove' => [$nasi]])->assertConflict(); // already paid
        $this->changes($order['Order_ID'], ['remove' => [$teh]])->assertOk()->assertJsonPath('OrderStatus', 'Paid');
    }

    public function test_unavailable_items_cannot_be_ordered_but_stay_on_earlier_orders(): void
    {
        $order = $this->createOrder([['menu_item_id' => 'ITM001', 'quantity' => 2]]);
        $item = $order['Items'][0]['OrderItem_ID'];
        DB::table('MenuItem')->where('MenuItem_ID', 'ITM001')->update(['IsAvailable' => false]);

        $this->apiAs($this->waiter)->postJson('/api/orders', [
            'order_type' => 'Takeaway', 'items' => [['menu_item_id' => 'ITM001', 'quantity' => 1]],
        ])->assertUnprocessable()->assertJsonPath('message', 'Nasi Goreng is no longer available. Remove it to continue.');
        $this->assertSame(1, DB::table('Order')->count());

        $this->changes($order['Order_ID'], ['update' => [['order_item_id' => $item, 'quantity' => 3]]])->assertUnprocessable();
        $this->changes($order['Order_ID'], ['update' => [['order_item_id' => $item, 'quantity' => 1, 'remark' => 'less oil']]])->assertOk();
    }

    // ------------------------------------------------------------- ownership

    public function test_waiter_cannot_see_or_change_another_waiters_order(): void
    {
        $order = $this->createOrder([['menu_item_id' => 'ITM001', 'quantity' => 1]]);
        $orderId = $order['Order_ID'];
        $itemId = $order['Items'][0]['OrderItem_ID'];

        $this->apiAs($this->otherWaiter)->getJson("/api/orders/{$orderId}")->assertNotFound();
        $this->apiAs($this->otherWaiter)->postJson("/api/orders/{$orderId}/changes", ['add' => [['menu_item_id' => 'ITM002', 'quantity' => 1]]])->assertNotFound();
        $this->apiAs($this->otherWaiter)->postJson("/api/orders/{$orderId}/changes", ['update' => [['order_item_id' => $itemId, 'quantity' => 2]]])->assertNotFound();
        $this->apiAs($this->otherWaiter)->postJson("/api/orders/{$orderId}/changes", ['remove' => [$itemId]])->assertNotFound();
    }

    public function test_order_list_only_shows_the_waiters_own_orders_for_the_business_day(): void
    {
        $this->createOrder([['menu_item_id' => 'ITM001', 'quantity' => 1]]);
        $this->createOrder([['menu_item_id' => 'ITM002', 'quantity' => 1]], [], $this->otherWaiter);

        // An order from yesterday (same waiter) must not appear.
        DB::table('Order')->insert([
            'Order_ID' => 'ORD09999',
            'Waiter_User_ID' => 'W001',
            'OrderType' => 'Dine-in',
            'TableNumber' => 2,
            'OrderStatus' => 'Paid',
            'TotalAmount' => 5.00,
            'OrderDate' => now()->subDay()->toDateString(),
            'OrderTime' => '12:00:00',
        ]);

        $orders = $this->apiAs($this->waiter)->getJson('/api/orders')->assertOk()->json();

        $this->assertCount(1, $orders);
        $this->assertSame('W001', $orders[0]['Waiter_User_ID']);
        $this->assertSame(1, $orders[0]['ItemCount']);
    }

    public function test_earlier_open_order_remains_available_for_payment(): void
    {
        $order = $this->createOrder([['menu_item_id' => 'ITM001', 'quantity' => 1]]);
        DB::table('Order')->where('Order_ID', $order['Order_ID'])
            ->update(['OrderDate' => now()->subDays(3)->toDateString()]);

        $this->apiAs($this->waiter)->getJson('/api/orders')
            ->assertOk()->assertJsonFragment(['Order_ID' => $order['Order_ID']]);
        $this->pay($order['Order_ID'], ['payment_method' => 'QR Pay'])->assertCreated();
    }

    // -------------------------------------------------------------- payments

    public function test_full_cash_payment_returns_change_and_closes_the_order(): void
    {
        $order = $this->createOrder([['menu_item_id' => 'ITM001', 'quantity' => 1]]);
        $orderId = $order['Order_ID'];

        $response = $this->pay($orderId, ['payment_method' => 'Cash', 'cash_received' => 20])
            ->assertCreated();

        $this->assertMatchesRegularExpression('/^PAY\d{5}$/', $response->json('Payment.Payment_ID'));
        $this->assertMoney(10.00, $response->json('Payment.AmountPaid'));
        $this->assertMoney(10.00, $response->json('Payment.ChangeGiven'));
        $this->assertMoney(0.00, $response->json('RemainingBalance'));
        $this->assertSame('Paid', $response->json('OrderStatus'));

        $this->assertDatabaseHas('Order', ['Order_ID' => $orderId, 'OrderStatus' => 'Paid']);
    }

    public function test_a_remark_is_kept_when_omitted_and_cleared_when_blank(): void
    {
        $order = $this->createOrder([['menu_item_id' => 'ITM001', 'quantity' => 1, 'remark' => 'Less spicy']]);
        $itemId = $order['Items'][0]['OrderItem_ID'];
        $remark = fn () => DB::table('OrderItem')->where('OrderItem_ID', $itemId)->value('Remark');

        $this->changes($order['Order_ID'], ['update' => [['order_item_id' => $itemId, 'quantity' => 2]]])->assertOk();
        $this->assertSame('Less spicy', $remark());
        $this->changes($order['Order_ID'], ['update' => [['order_item_id' => $itemId, 'quantity' => 2, 'remark' => '']]])->assertOk();
        $this->assertNull($remark());
    }

    public function test_insufficient_cash_is_rejected_and_nothing_is_saved(): void
    {
        $order = $this->createOrder([['menu_item_id' => 'ITM001', 'quantity' => 1]]);

        $this->pay($order['Order_ID'], ['payment_method' => 'Cash', 'cash_received' => 5])
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Insufficient Cash Amount');

        $this->assertSame(0, DB::table('Payment')->count());
        $this->assertDatabaseHas('Order', ['Order_ID' => $order['Order_ID'], 'OrderStatus' => 'Open']);
    }

    public function test_qr_payment_has_no_change(): void
    {
        $order = $this->createOrder([['menu_item_id' => 'ITM001', 'quantity' => 1]]);

        $response = $this->pay($order['Order_ID'], ['payment_method' => 'QR Pay'])->assertCreated();

        $this->assertMoney(0.00, $response->json('Payment.ChangeGiven'));
        $this->assertSame('Paid', $response->json('OrderStatus'));
    }

    public function test_split_payment_by_item_quantity(): void
    {
        $order = $this->createOrder([['menu_item_id' => 'ITM001', 'quantity' => 2]]);
        $orderId = $order['Order_ID'];
        $itemId = $order['Items'][0]['OrderItem_ID'];

        $first = $this->pay($orderId, [
            'payment_method' => 'Cash',
            'cash_received' => 10,
            'items' => [['order_item_id' => $itemId, 'quantity' => 1]],
        ])->assertCreated();

        $this->assertMoney(10.00, $first->json('Payment.AmountPaid'));
        $this->assertMoney(10.00, $first->json('RemainingBalance'));
        $this->assertSame('Open', $first->json('OrderStatus'));

        // Only one of the two is still unpaid.
        $this->pay($orderId, [
            'payment_method' => 'QR Pay',
            'items' => [['order_item_id' => $itemId, 'quantity' => 2]],
        ])->assertUnprocessable();

        $second = $this->pay($orderId, [
            'payment_method' => 'QR Pay',
            'items' => [['order_item_id' => $itemId, 'quantity' => 1]],
        ])->assertCreated();

        $this->assertMoney(10.00, $second->json('Payment.AmountPaid'));
        $this->assertMoney(0.00, $second->json('RemainingBalance'));
        $this->assertSame('Paid', $second->json('OrderStatus'));

        $this->apiAs($this->waiter)->getJson("/api/orders/{$orderId}/payments")->assertJsonCount(2);
    }

    public function test_payment_cannot_exceed_the_ordered_quantity(): void
    {
        $order = $this->createOrder([['menu_item_id' => 'ITM001', 'quantity' => 1]]);
        $itemId = $order['Items'][0]['OrderItem_ID'];

        $this->pay($order['Order_ID'], [
            'payment_method' => 'Cash',
            'cash_received' => 100,
            'items' => [['order_item_id' => $itemId, 'quantity' => 5]],
        ])->assertUnprocessable();
    }

    public function test_payment_requires_a_valid_method_and_cash_amount(): void
    {
        $order = $this->createOrder([['menu_item_id' => 'ITM001', 'quantity' => 1]]);

        $this->pay($order['Order_ID'], ['payment_method' => 'Card'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('payment_method');

        $this->pay($order['Order_ID'], ['payment_method' => 'Cash'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('cash_received');
    }

    public function test_a_paid_order_cannot_be_paid_again_or_modified(): void
    {
        $order = $this->createOrder([['menu_item_id' => 'ITM001', 'quantity' => 1]]);
        $orderId = $order['Order_ID'];
        $itemId = $order['Items'][0]['OrderItem_ID'];

        $this->pay($orderId, ['payment_method' => 'Cash', 'cash_received' => 10])->assertCreated();

        $this->pay($orderId, ['payment_method' => 'Cash', 'cash_received' => 10])->assertStatus(409);
        $this->changes($orderId, ['add' => [['menu_item_id' => 'ITM002', 'quantity' => 1]]])->assertStatus(409);
        $this->changes($orderId, ['update' => [['order_item_id' => $itemId, 'quantity' => 2]]])->assertStatus(409);
        $this->changes($orderId, ['remove' => [$itemId]])->assertStatus(409);
    }

    public function test_partial_payment_keeps_unpaid_items_editable(): void
    {
        $order = $this->createOrder([['menu_item_id' => 'ITM001', 'quantity' => 2]]);
        $orderId = $order['Order_ID'];
        $itemId = $order['Items'][0]['OrderItem_ID'];

        $this->pay($orderId, [
            'payment_method' => 'Cash',
            'cash_received' => 10,
            'items' => [['order_item_id' => $itemId, 'quantity' => 1]],
        ])->assertCreated();

        $this->changes($orderId, ['add' => [['menu_item_id' => 'ITM002', 'quantity' => 1]]])->assertOk();
        $addOn = DB::table('OrderItem')->where('Order_ID', $orderId)->where('MenuItem_ID', 'ITM002')->value('OrderItem_ID');

        $this->changes($orderId, ['update' => [['order_item_id' => $itemId, 'quantity' => 3]]])->assertStatus(409);

        $this->changes($orderId, ['update' => [['order_item_id' => $addOn, 'quantity' => 2]]])->assertOk();
        $this->assertMoney(7.00, DB::table('OrderItem')->where('OrderItem_ID', $addOn)->value('Subtotal'));

        $this->apiAs($this->waiter)
            ->getJson("/api/orders/{$orderId}/payment")
            ->assertOk()->assertJsonPath('Items.0.PaidQuantity', 1)->assertJsonPath('Items.0.RemainingQuantity', 1);
    }

    public function test_payment_summary_shows_amount_paid_and_remaining_balance(): void
    {
        $order = $this->createOrder([['menu_item_id' => 'ITM001', 'quantity' => 2]]);
        $orderId = $order['Order_ID'];
        $itemId = $order['Items'][0]['OrderItem_ID'];

        $this->pay($orderId, [
            'payment_method' => 'Cash',
            'cash_received' => 10,
            'items' => [['order_item_id' => $itemId, 'quantity' => 1]],
        ])->assertCreated();

        $summary = $this->apiAs($this->waiter)->getJson("/api/orders/{$orderId}/payment")->assertOk();

        $this->assertMoney(20.00, $summary->json('TotalAmount'));
        $this->assertMoney(10.00, $summary->json('AlreadyPaid'));
        $this->assertMoney(10.00, $summary->json('RemainingBalance'));
        $this->assertCount(1, $summary->json('Items'));
    }

    public function test_payment_cannot_be_recorded_against_another_waiters_order(): void
    {
        $order = $this->createOrder([['menu_item_id' => 'ITM001', 'quantity' => 1]]);

        $this->pay($order['Order_ID'], ['payment_method' => 'QR Pay'], $this->otherWaiter)
            ->assertNotFound();

        $this->assertSame(0, DB::table('Payment')->count());
    }

    public function test_an_order_with_only_free_items_can_be_paid(): void
    {
        DB::table('MenuItem')->where('MenuItem_ID', 'ITM002')->update(['Price' => 0]);
        $order = $this->createOrder([['menu_item_id' => 'ITM002', 'quantity' => 1]]);

        $this->pay($order['Order_ID'], ['payment_method' => 'Cash', 'cash_received' => 0])
            ->assertCreated()->assertJsonPath('OrderStatus', 'Paid');
        $this->pay($order['Order_ID'], ['payment_method' => 'Cash', 'cash_received' => 0])->assertConflict();
        $this->assertSame(1, DB::table('Payment')->count());
    }

    public function test_sending_the_same_save_again_does_not_save_it_twice(): void
    {
        $body = ['order_type' => 'Takeaway', 'items' => [['menu_item_id' => 'ITM001', 'quantity' => 1]]];
        $send = fn (string $id, $waiter) => $this->apiAs($waiter)->postJson('/api/orders', $body, ['X-Request-Id' => $id]);

        $first = $send('a', $this->waiter)->assertCreated();
        $again = $send('a', $this->waiter)->assertCreated();
        $this->assertSame($first->json(), $again->json());
        $this->assertSame(1, DB::table('Order')->count());

        // A new id is a new order, and one waiter's id never shows another waiter's order.
        $send('b', $this->waiter)->assertCreated();
        $send('a', $this->otherWaiter)->assertCreated();
        $this->assertSame(3, DB::table('Order')->count());

        // A refused save is not remembered, so it can be sent again.
        $restock = fn (float $quantity) => $this->apiAs($this->kitchen)
            ->postJson('/api/stock/restock', ['ingredient_id' => 'ING001', 'quantity' => $quantity], ['X-Request-Id' => 'c']);
        $restock(0)->assertUnprocessable();
        $restock(5)->assertOk();
        $restock(5)->assertOk();
        $this->assertCount(1, $this->stockLogs('ING001', 'Restock'));
    }
}
