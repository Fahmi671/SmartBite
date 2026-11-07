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

        $this->apiAs($this->waiter)
            ->postJson("/api/orders/{$orderId}/items", ['menu_item_id' => 'ITM002', 'quantity' => 2])
            ->assertCreated()
            ->assertJsonPath('Subtotal', '7.00');

        $this->apiAs($this->waiter)
            ->getJson("/api/orders/{$orderId}")
            ->assertOk()
            ->assertJsonPath('TotalAmount', '17.00')
            ->assertJsonCount(2, 'Items');
    }

    public function test_updating_an_item_changes_quantity_modifiers_and_total(): void
    {
        $order = $this->createOrder([['menu_item_id' => 'ITM001', 'quantity' => 1]]);
        $orderId = $order['Order_ID'];
        $itemId = $order['Items'][0]['OrderItem_ID'];

        $this->apiAs($this->waiter)
            ->patchJson("/api/orders/{$orderId}/items/{$itemId}", [
                'quantity' => 3,
                'modifier_ids' => ['MOD001'],
            ])
            ->assertOk()
            ->assertJsonPath('Subtotal', '36.00');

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
        $itemId = $order['Items'][0]['OrderItem_ID'];

        $this->apiAs($this->waiter)
            ->deleteJson("/api/orders/{$orderId}/items/{$itemId}")
            ->assertOk();

        $this->apiAs($this->waiter)
            ->getJson("/api/orders/{$orderId}")
            ->assertJsonPath('TotalAmount', '3.50')
            ->assertJsonCount(1, 'Items');
    }

    public function test_removing_the_last_item_closes_the_order(): void
    {
        $order = $this->createOrder([['menu_item_id' => 'ITM001', 'quantity' => 1]]);
        $orderId = $order['Order_ID'];
        $itemId = $order['Items'][0]['OrderItem_ID'];

        $this->apiAs($this->waiter)
            ->deleteJson("/api/orders/{$orderId}/items/{$itemId}")
            ->assertOk();

        $this->assertDatabaseHas('Order', ['Order_ID' => $orderId, 'OrderStatus' => 'Paid']);
    }

    // ------------------------------------------------------------- ownership

    public function test_waiter_cannot_see_or_change_another_waiters_order(): void
    {
        $order = $this->createOrder([['menu_item_id' => 'ITM001', 'quantity' => 1]]);
        $orderId = $order['Order_ID'];
        $itemId = $order['Items'][0]['OrderItem_ID'];

        $this->apiAs($this->otherWaiter)->getJson("/api/orders/{$orderId}")->assertNotFound();
        $this->apiAs($this->otherWaiter)->postJson("/api/orders/{$orderId}/items", ['menu_item_id' => 'ITM002', 'quantity' => 1])->assertNotFound();
        $this->apiAs($this->otherWaiter)->patchJson("/api/orders/{$orderId}/items/{$itemId}", ['quantity' => 2])->assertNotFound();
        $this->apiAs($this->otherWaiter)->deleteJson("/api/orders/{$orderId}/items/{$itemId}")->assertNotFound();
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

        $this->pay($orderId, [
            'payment_method' => 'QR Pay',
            'items' => [['order_item_id' => $itemId, 'quantity' => 1]],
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
        $this->apiAs($this->waiter)->postJson("/api/orders/{$orderId}/items", ['menu_item_id' => 'ITM002', 'quantity' => 1])->assertStatus(409);
        $this->apiAs($this->waiter)->patchJson("/api/orders/{$orderId}/items/{$itemId}", ['quantity' => 2])->assertStatus(409);
        $this->apiAs($this->waiter)->deleteJson("/api/orders/{$orderId}/items/{$itemId}")->assertStatus(409);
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

        $addOn = $this->apiAs($this->waiter)
            ->postJson("/api/orders/{$orderId}/items", ['menu_item_id' => 'ITM002', 'quantity' => 1])
            ->assertCreated();

        $this->apiAs($this->waiter)
            ->patchJson("/api/orders/{$orderId}/items/{$itemId}", ['quantity' => 3])
            ->assertStatus(409);

        $this->apiAs($this->waiter)
            ->patchJson("/api/orders/{$orderId}/items/{$addOn->json('OrderItem_ID')}", ['quantity' => 2])
            ->assertOk()->assertJsonPath('Subtotal', '7.00');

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
}
