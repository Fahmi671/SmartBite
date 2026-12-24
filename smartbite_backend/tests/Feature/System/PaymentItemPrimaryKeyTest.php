<?php

namespace Tests\Feature\System;

use App\Models\PaymentItem;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Tests\SystemTestCase;

class PaymentItemPrimaryKeyTest extends SystemTestCase
{
    public function test_split_payments_generate_ids_and_migration_preserves_allocations(): void
    {
        $order = $this->createOrder([
            ['menu_item_id' => 'ITM001', 'quantity' => 2],
            ['menu_item_id' => 'ITM002', 'quantity' => 1],
        ]);
        $firstItem = $order['Items'][0]['OrderItem_ID'];
        $this->pay($order['Order_ID'], [
            'payment_method' => 'Cash', 'cash_received' => 10,
            'items' => [['order_item_id' => $firstItem, 'quantity' => 1]],
        ])->assertCreated()->assertJsonPath('OrderStatus', 'Open');
        $this->pay($order['Order_ID'], ['payment_method' => 'QR Pay'])
            ->assertCreated()->assertJsonPath('OrderStatus', 'Paid');

        $allocations = PaymentItem::all();
        $this->assertCount(3, $allocations);
        $this->assertCount(3, $allocations->pluck('PaymentItem_ID')->unique());
        foreach ($allocations as $allocation) {
            $this->assertGreaterThan(0, $allocation->getKey());
            $this->assertSame($allocation->OrderItem_ID, PaymentItem::findOrFail($allocation->getKey())->OrderItem_ID);
        }
        $before = DB::table('PaymentItem')->select('Payment_ID', 'OrderItem_ID', 'QuantityPaid')
            ->orderBy('Payment_ID')->orderBy('OrderItem_ID')->get()->toJson();
        $migration = require database_path('migrations/2026_11_14_000000_add_payment_item_primary_key.php');
        DB::transaction(function () use ($migration) {
            $migration->down();
            $migration->up();
        });
        $after = DB::table('PaymentItem')->select('Payment_ID', 'OrderItem_ID', 'QuantityPaid')
            ->orderBy('Payment_ID')->orderBy('OrderItem_ID')->get()->toJson();
        $this->assertSame($before, $after);
        $this->assertSame(3, PaymentItem::whereNotNull('PaymentItem_ID')->count());
        $this->apiAs($this->waiter)->getJson('/api/orders/'.$order['Order_ID'].'/payments')
            ->assertOk()->assertJsonCount(2);
    }

    public function test_duplicate_payment_item_pair_is_rejected(): void
    {
        $order = $this->createOrder([['menu_item_id' => 'ITM001', 'quantity' => 1]]);
        $this->pay($order['Order_ID'], ['payment_method' => 'QR Pay'])->assertCreated();
        $allocation = PaymentItem::firstOrFail();
        try {
            PaymentItem::create($allocation->only(['Payment_ID', 'OrderItem_ID', 'QuantityPaid']));
            $this->fail('Duplicate payment and order item pair was accepted.');
        } catch (QueryException $exception) {
            $this->assertSame('23505', $exception->getCode());
        }
    }
}
