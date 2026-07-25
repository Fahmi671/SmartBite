<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Every controller that generates a prefixed ID (CAT001, ORD00042, ...) used
 * its own copy-pasted "SELECT MAX(id)+1" logic. That pattern already caused
 * a real duplicate-key crash under concurrency in
 * DemandPredictionController (fixed separately with demand_prediction_id_seq)
 * — the same race exists in every other controller using the same pattern,
 * including two independent copies of "next stock log ID" (IngredientController
 * and StockController) that could race against each other. Postgres
 * sequences are atomic under any level of concurrency; this migration adds
 * one per remaining ID space, each starting past whatever's already in the
 * table so existing rows are never revisited.
 */
return new class extends Migration
{
    /** [sequence name, table, id column, prefix, zero-pad length] */
    private const SEQUENCES = [
        ['category_id_seq', 'Category', 'Category_ID', 'CAT', 3],
        ['ingredient_id_seq', 'Ingredient', 'Ingredient_ID', 'ING', 3],
        ['stock_log_id_seq', 'StockHistoryLog', 'StockLog_ID', 'SLG', 5],
        ['menu_item_id_seq', 'MenuItem', 'MenuItem_ID', 'ITM', 3],
        ['menu_item_modifier_id_seq', 'MenuItemModifier', 'MenuItemModifier_ID', 'MIM', 3],
        ['modifier_id_seq', 'Modifier', 'Modifier_ID', 'MOD', 3],
        ['order_id_seq', 'Order', 'Order_ID', 'ORD', 5],
        ['order_item_id_seq', 'OrderItem', 'OrderItem_ID', 'OIT', 5],
        ['order_item_modifier_id_seq', 'OrderItemModifier', 'OrderItemModifier_ID', 'OIM', 5],
        ['payment_id_seq', 'Payment', 'Payment_ID', 'PAY', 5],
        ['waste_log_id_seq', 'WasteLog', 'WasteLog_ID', 'WST', 5],
    ];

    /** User_ID is role-prefixed (M/W/K) with each role counted independently. */
    private const USER_SEQUENCES = [
        ['manager_id_seq', 'M'],
        ['waiter_id_seq', 'W'],
        ['kitchenstaff_id_seq', 'K'],
    ];

    public function up(): void
    {
        foreach (self::SEQUENCES as [$seqName, $table, $column, $prefix, $pad]) {
            $this->createSequence($seqName, $this->nextStart($table, $column, $prefix));
        }

        foreach (self::USER_SEQUENCES as [$seqName, $prefix]) {
            $this->createSequence($seqName, $this->nextStart('User', 'User_ID', $prefix));
        }
    }

    public function down(): void
    {
        foreach ([...self::SEQUENCES, ...self::USER_SEQUENCES] as $row) {
            DB::statement('DROP SEQUENCE IF EXISTS '.$row[0]);
        }
    }

    private function nextStart(string $table, string $column, string $prefix): int
    {
        $maxId = DB::table($table)->where($column, 'like', "{$prefix}%")->orderByDesc($column)->value($column);

        return $maxId ? ((int) substr($maxId, strlen($prefix))) + 1 : 1;
    }

    private function createSequence(string $name, int $start): void
    {
        DB::statement("CREATE SEQUENCE IF NOT EXISTS {$name} START WITH {$start}");
    }
};
