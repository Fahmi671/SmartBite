<?php

namespace Tests\Unit;

use App\Support\IngredientStock;
use App\Http\Controllers\WasteController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class IngredientStockValidationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::connection()->getPdo()->sqliteCreateFunction('GREATEST', fn (...$values) => max($values));
        DB::unprepared('
            CREATE TABLE "Ingredient" ("Ingredient_ID" TEXT PRIMARY KEY);
            CREATE TABLE "StockHistoryLog" ("Ingredient_ID" TEXT, "LogDate" TEXT, "LogTime" TEXT, "LogType" TEXT, "Quantity" NUMERIC);
            CREATE TABLE "WasteLog" ("Ingredient_ID" TEXT, "LogDate" TEXT, "QuantityWaste" NUMERIC);
            INSERT INTO "Ingredient" VALUES (\'ING001\');
        ');
    }

    private function stock(string $type, float $quantity): void
    {
        DB::table('StockHistoryLog')->insert([
            'Ingredient_ID' => 'ING001', 'LogDate' => '2026-11-03', 'LogType' => $type, 'Quantity' => $quantity,
        ]);
    }

    public function test_waste_cannot_exceed_carried_stock_without_todays_opening(): void
    {
        $this->travelTo(\Illuminate\Support\Carbon::parse('2026-11-04 12:00'));
        $this->stock('Closing', 5);
        DB::table('WasteLog')->insert(['Ingredient_ID' => 'ING001', 'LogDate' => '2026-11-04', 'QuantityWaste' => 2]);
        try {
            (new WasteController)->store(Request::create('/api/waste', 'POST', [
                'ingredient_id' => 'ING001', 'quantity' => 4, 'reason' => 'Spoiled',
            ]));
            $this->fail('Only 3 units remain.');
        } catch (ValidationException $e) {
            $this->assertStringContainsString('available stock (3)', $e->getMessage());
        }
        $this->assertEquals(2, DB::table('WasteLog')->sum('QuantityWaste'));
    }

    public function test_missing_opening_rolls_back_closing(): void
    {
        try {
            IngredientStock::recordChange(['ING001'], '2026-11-03', fn () => $this->stock('Closing', 0));
            $this->fail('Closing requires a saved opening.');
        } catch (ValidationException $e) {
            $this->assertStringContainsString('opening stock', $e->getMessage());
        }
        $this->assertSame(0, DB::table('StockHistoryLog')->count());
    }

    public function test_waste_reduces_allowed_closing_and_invalid_changes_are_rolled_back(): void
    {
        $this->stock('Opening', 10);
        DB::table('WasteLog')->insert(['Ingredient_ID' => 'ING001', 'LogDate' => '2026-11-03', 'QuantityWaste' => 5]);
        try {
            IngredientStock::recordChange(['ING001'], '2026-11-03', fn () => $this->stock('Closing', 8));
            $this->fail('Closing plus waste exceeds stock.');
        } catch (ValidationException $e) {
            $this->assertStringContainsString('does not reconcile', $e->getMessage());
        }
        $this->assertSame(0, DB::table('StockHistoryLog')->where('LogType', 'Closing')->count());
        IngredientStock::recordChange(['ING001'], '2026-11-03', fn () => $this->stock('Closing', 5));
        $this->assertEqualsWithDelta(0, IngredientStock::dailyTotals('2026-11-03', '2026-11-03')->first()->consumption, 0.000001);

        try {
            IngredientStock::recordChange(['ING001'], '2026-11-03', fn () =>
                DB::table('WasteLog')->update(['QuantityWaste' => 6]));
            $this->fail('Later waste cannot invalidate the closing count.');
        } catch (ValidationException) {
            $this->assertEquals(5, DB::table('WasteLog')->value('QuantityWaste'));
        }
        try {
            IngredientStock::recordChange(['ING001'], '2026-11-03', fn () =>
                DB::table('StockHistoryLog')->where('LogType', 'Opening')->update(['Quantity' => 9]));
            $this->fail('An opening correction cannot invalidate the closing count.');
        } catch (ValidationException) {
            $this->assertEquals(10, DB::table('StockHistoryLog')->where('LogType', 'Opening')->value('Quantity'));
        }
    }

    public function test_decimal_balance_is_valid_and_failed_batches_rollback_all_rows(): void
    {
        $this->stock('Opening', 0.1);
        $this->stock('Restock', 0.2);
        IngredientStock::recordChange(['ING001'], '2026-11-03', fn () => $this->stock('Closing', 0.3));
        $this->assertEqualsWithDelta(0, IngredientStock::dailyTotals('2026-11-03', '2026-11-03')->first()->consumption, 0.000001);
        DB::table('Ingredient')->insert(['Ingredient_ID' => 'ING002']);
        try {
            IngredientStock::recordChange(['ING001', 'ING002'], '2026-11-03', function () {
                DB::table('StockHistoryLog')->where('Ingredient_ID', 'ING001')->where('LogType', 'Opening')->update(['Quantity' => 1]);
                DB::table('StockHistoryLog')->insert([
                    'Ingredient_ID' => 'ING002', 'LogDate' => '2026-11-03', 'LogType' => 'Closing', 'Quantity' => 0,
                ]);
            });
            $this->fail('A bad ingredient must reject the entire batch.');
        } catch (ValidationException) {
            $this->assertEquals(0.1, DB::table('StockHistoryLog')->where('Ingredient_ID', 'ING001')->where('LogType', 'Opening')->value('Quantity'));
            $this->assertSame(0, DB::table('StockHistoryLog')->where('Ingredient_ID', 'ING002')->count());
        }
    }
}
