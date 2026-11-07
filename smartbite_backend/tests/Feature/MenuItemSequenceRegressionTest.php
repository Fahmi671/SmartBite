<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Tests\SystemTestCase;

/**
 * Regression cover for the "SELECT MAX(id)+1" race that used to hand two
 * concurrent requests the same primary key. IDs must come from Postgres
 * sequences and stay unique and gap-free in a single-threaded run.
 */
class MenuItemSequenceRegressionTest extends SystemTestCase
{
    public function test_menu_item_ids_are_unique_and_sequential(): void
    {
        for ($i = 1; $i <= 3; $i++) {
            $this->actingAs($this->manager)
                ->post('/menu/additem', [
                    'item_name' => "Extra Item {$i}",
                    'category_id' => 'CAT001',
                    'price' => 1.00,
                ])
                ->assertRedirect('/menu/listmenuitem');
        }

        $ids = DB::table('MenuItem')->orderBy('MenuItem_ID')->pluck('MenuItem_ID')->all();

        $this->assertSame(
            ['ITM001', 'ITM002', 'ITM003', 'ITM004', 'ITM005', 'ITM006'],
            $ids
        );
    }

    public function test_ids_come_from_sequences_not_from_the_highest_existing_row(): void
    {
        // A row written outside the app (or a rolled-back ID) must not move the
        // next ID. MAX(id)+1 would hand out ITM100 here; a sequence gives ITM004.
        DB::table('MenuItem')->insert([
            'MenuItem_ID' => 'ITM099',
            'Manager_User_ID' => 'M001',
            'Category_ID' => 'CAT001',
            'ItemName' => 'Manual Row',
            'Price' => 1.00,
            'IsAvailable' => true,
        ]);

        $this->actingAs($this->manager)
            ->post('/menu/additem', [
                'item_name' => 'Via App',
                'category_id' => 'CAT001',
                'price' => 1.00,
            ])
            ->assertRedirect('/menu/listmenuitem');

        $this->assertDatabaseHas('MenuItem', ['MenuItem_ID' => 'ITM004', 'ItemName' => 'Via App']);
    }

    public function test_order_item_and_modifier_ids_are_unique_across_orders(): void
    {
        $first = $this->createOrder([
            ['menu_item_id' => 'ITM001', 'quantity' => 1, 'modifier_ids' => ['MOD001', 'MOD002']],
            ['menu_item_id' => 'ITM002', 'quantity' => 1, 'modifier_ids' => ['MOD002']],
        ]);
        $second = $this->createOrder([['menu_item_id' => 'ITM001', 'quantity' => 1]]);

        $this->assertSame(['ORD00001', 'ORD00002'], [$first['Order_ID'], $second['Order_ID']]);
        $this->assertSame(
            ['OIT00001', 'OIT00002', 'OIT00003'],
            DB::table('OrderItem')->orderBy('OrderItem_ID')->pluck('OrderItem_ID')->all()
        );
        $this->assertSame(
            ['OIM00001', 'OIM00002', 'OIM00003'],
            DB::table('OrderItemModifier')->orderBy('OrderItemModifier_ID')->pluck('OrderItemModifier_ID')->all()
        );
    }

    public function test_payment_ids_are_sequential_across_split_payments(): void
    {
        $order = $this->createOrder([['menu_item_id' => 'ITM001', 'quantity' => 2]]);
        $orderId = $order['Order_ID'];
        $itemId = $order['Items'][0]['OrderItem_ID'];

        $first = $this->pay($orderId, [
            'payment_method' => 'Cash',
            'cash_received' => 10,
            'items' => [['order_item_id' => $itemId, 'quantity' => 1]],
        ])->assertCreated();

        $second = $this->pay($orderId, ['payment_method' => 'QR Pay'])->assertCreated();

        $this->assertSame('PAY00001', $first->json('Payment.Payment_ID'));
        $this->assertSame('PAY00002', $second->json('Payment.Payment_ID'));
    }
}
