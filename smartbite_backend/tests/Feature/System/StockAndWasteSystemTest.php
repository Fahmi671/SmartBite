<?php

namespace Tests\Feature\System;

use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Tests\SystemTestCase;

class StockAndWasteSystemTest extends SystemTestCase
{
    private function opening(array $entries): TestResponse
    {
        return $this->apiAs($this->kitchen)->postJson('/api/stock/opening', ['entries' => $entries]);
    }

    private function restock(string $ingredientId, float $quantity): TestResponse
    {
        return $this->apiAs($this->kitchen)
            ->postJson('/api/stock/restock', ['ingredient_id' => $ingredientId, 'quantity' => $quantity]);
    }

    private function closing(array $entries): TestResponse
    {
        return $this->apiAs($this->kitchen)->postJson('/api/stock/closing', ['entries' => $entries]);
    }

    private function waste(string $ingredientId, float $quantity, string $reason = 'Spoiled'): TestResponse
    {
        return $this->apiAs($this->kitchen)
            ->postJson('/api/waste', ['ingredient_id' => $ingredientId, 'quantity' => $quantity, 'reason' => $reason]);
    }

    private function stockIndex(): array
    {
        return $this->apiAs($this->kitchen)->getJson('/api/ingredients')->assertOk()->json();
    }

    private function stockFor(string $ingredientId): array
    {
        return collect($this->stockIndex())->firstWhere('Ingredient_ID', $ingredientId);
    }

    // ----------------------------------------------------------- stock hub

    public function test_stock_hub_lists_every_ingredient_with_empty_day_fields(): void
    {
        $index = $this->stockIndex();

        $this->assertCount(2, $index);
        $this->assertSame('Rice', $index[0]['IngredientName']); // by category, then ID
        $this->assertSame('Chicken', $index[1]['IngredientName']);

        $rice = $this->stockFor('ING001');
        $this->assertNull($rice['openingQty']);
        $this->assertNull($rice['closingQty']);
        $this->assertNull($rice['previousClosing']);
        $this->assertMoney(0, $rice['restockToday']);
        $this->assertMoney(0, $rice['wasteToday']);
    }

    public function test_opening_stock_is_saved_and_shown(): void
    {
        $this->opening([
            ['ingredient_id' => 'ING001', 'quantity' => 10],
            ['ingredient_id' => 'ING002', 'quantity' => 4],
        ])->assertOk();

        $this->assertMoney(10, $this->stockFor('ING001')['openingQty']);
        $this->assertMoney(4, $this->stockFor('ING002')['openingQty']);

        $this->assertSame(2, DB::table('StockHistoryLog')->where('LogType', 'Opening')->count());
    }

    public function test_saving_opening_again_replaces_the_days_entry(): void
    {
        $this->opening([['ingredient_id' => 'ING001', 'quantity' => 10]])->assertOk();
        $this->opening([['ingredient_id' => 'ING001', 'quantity' => 12]])->assertOk();

        $logs = DB::table('StockHistoryLog')->where('Ingredient_ID', 'ING001')->where('LogType', 'Opening')->get();
        $this->assertCount(1, $logs);
        $this->assertMoney(12, $logs[0]->Quantity);
    }

    public function test_restock_is_added_to_the_days_total(): void
    {
        $this->opening([['ingredient_id' => 'ING001', 'quantity' => 10]])->assertOk();
        $this->restock('ING001', 5)->assertOk();
        $this->restock('ING001', 2.5)->assertOk();

        $this->assertMoney(7.5, $this->stockFor('ING001')['restockToday']);
    }

    public function test_closing_computes_consumption_including_waste(): void
    {
        $this->opening([['ingredient_id' => 'ING001', 'quantity' => 10]])->assertOk();
        $this->restock('ING001', 5)->assertOk();
        $this->waste('ING001', 1)->assertCreated();

        $response = $this->closing([['ingredient_id' => 'ING001', 'quantity' => 8]])->assertOk();

        // 10 opening + 5 restock - 8 closing - 1 waste = 6 consumed
        $this->assertMoney(6, $response->json('consumption.ING001'));

        $rice = $this->stockFor('ING001');
        $this->assertMoney(10, $rice['openingQty']);
        $this->assertMoney(8, $rice['closingQty']);
        $this->assertMoney(5, $rice['restockToday']);
        $this->assertMoney(1, $rice['wasteToday']);
    }

    public function test_manager_sees_movements_current_stock_and_historical_consumption(): void
    {
        $this->opening([['ingredient_id' => 'ING001', 'quantity' => 10]])->assertOk();
        $this->restock('ING001', 5)->assertOk();
        $this->waste('ING001', 1)->assertCreated();
        $this->assertMoney(14, \App\Support\IngredientStock::currentLevels()->get('ING001'));
        $this->closing([['ingredient_id' => 'ING001', 'quantity' => 3]])->assertOk();
        $date = today()->toDateString();
        \Illuminate\Support\Carbon::setTestNow(now()->addDay());
        $manager = $this->actingAs($this->manager);
        $report = $manager->get('/inventory?date='.$date)->assertOk();
        $this->assertMoney(11, $report->viewData('dailyTotals')['ING001']->consumption);
        $this->assertMoney(3, $report->viewData('ingredients')->firstWhere('Ingredient_ID', 'ING001')->currentStock);
        $manager->get('/dashboard')->assertOk()->assertViewHas('lowStockCount', 1);
        $forecast = $manager->postJson('/demand-prediction/generate', ['target_date' => today()->toDateString(), 'operations' => 1])->assertOk();
        $rice = collect($forecast->json('results'))->firstWhere('Ingredient', 'Rice');
        $this->assertMoney(13, $rice['RecommendedPurchaseAmount']); // 11 predicted + 5 minimum - 3 in stock
    }

    public function test_closing_cannot_exceed_opening_plus_restock(): void
    {
        $this->opening([['ingredient_id' => 'ING001', 'quantity' => 10]])->assertOk();

        $this->closing([['ingredient_id' => 'ING001', 'quantity' => 11]])
            ->assertUnprocessable();

        $this->assertSame(0, DB::table('StockHistoryLog')->where('LogType', 'Closing')->count());
    }

    public function test_closing_cannot_be_negative(): void
    {
        $this->opening([['ingredient_id' => 'ING001', 'quantity' => 10]])->assertOk();

        $this->closing([['ingredient_id' => 'ING001', 'quantity' => -1]])->assertUnprocessable();

        $this->assertSame(0, DB::table('StockHistoryLog')->where('LogType', 'Closing')->count());
    }

    public function test_saving_closing_again_replaces_it_and_recomputes(): void
    {
        $this->opening([['ingredient_id' => 'ING001', 'quantity' => 10]])->assertOk();

        $this->closing([['ingredient_id' => 'ING001', 'quantity' => 8]])->assertOk();
        $response = $this->closing([['ingredient_id' => 'ING001', 'quantity' => 9]])->assertOk();

        $logs = DB::table('StockHistoryLog')->where('Ingredient_ID', 'ING001')->where('LogType', 'Closing')->get();
        $this->assertCount(1, $logs);
        $this->assertMoney(9, $logs[0]->Quantity);
        $this->assertMoney(1, $response->json('consumption.ING001'));
    }

    public function test_waste_cannot_exceed_recorded_stock(): void
    {
        $this->opening([['ingredient_id' => 'ING001', 'quantity' => 2]])->assertOk();
        $this->waste('ING001', 5)->assertUnprocessable();

        $this->assertSame(0, DB::table('WasteLog')->count());
    }

    public function test_closing_requires_a_saved_opening_even_when_zero(): void
    {
        $this->closing([['ingredient_id' => 'ING001', 'quantity' => 0]])
            ->assertUnprocessable()->assertJsonValidationErrors('entries');
        $this->assertSame(0, DB::table('StockHistoryLog')->where('LogType', 'Closing')->count());
        $this->opening([['ingredient_id' => 'ING001', 'quantity' => 0]])->assertOk();
        $this->closing([['ingredient_id' => 'ING001', 'quantity' => 0]])->assertOk();
    }

    public function test_closing_subtracts_waste_from_its_maximum_and_rejects_a_batch_atomically(): void
    {
        $this->opening([
            ['ingredient_id' => 'ING001', 'quantity' => 10],
            ['ingredient_id' => 'ING002', 'quantity' => 4],
        ])->assertOk();
        $this->waste('ING001', 5)->assertCreated();
        $this->closing([
            ['ingredient_id' => 'ING002', 'quantity' => 2],
            ['ingredient_id' => 'ING001', 'quantity' => 8],
        ])->assertUnprocessable();
        $this->assertSame(0, DB::table('StockHistoryLog')->where('LogType', 'Closing')->count());
        $this->closing([['ingredient_id' => 'ING001', 'quantity' => 5]])
            ->assertOk()->assertJsonPath('consumption.ING001', 0);
    }

    public function test_later_changes_cannot_invalidate_the_closing_count(): void
    {
        $this->opening([['ingredient_id' => 'ING001', 'quantity' => 10]])->assertOk();
        $this->closing([['ingredient_id' => 'ING001', 'quantity' => 8]])->assertOk();
        $this->waste('ING001', 3)->assertUnprocessable();
        $this->assertSame(0, DB::table('WasteLog')->count());
        $this->opening([['ingredient_id' => 'ING001', 'quantity' => 7]])->assertUnprocessable();
        $this->assertMoney(10, $this->stockFor('ING001')['openingQty']);
        $this->waste('ING001', 2)->assertCreated();
        $this->closing([['ingredient_id' => 'ING001', 'quantity' => 8]])
            ->assertOk()->assertJsonPath('consumption.ING001', 0);
    }

    public function test_stock_keeps_three_decimals(): void
    {
        $this->opening([['ingredient_id' => 'ING001', 'quantity' => 5.125]])->assertOk();
        $this->restock('ING001', 0.001)->assertOk();
        $this->waste('ING001', 0.0004)->assertUnprocessable();
        $this->waste('ING001', 0.126)->assertCreated();
        // 5.125 + 0.001 - 0.126 = 5.000 is the most that can be left.
        $this->closing([['ingredient_id' => 'ING001', 'quantity' => 5.001]])->assertUnprocessable();
        $used = $this->closing([['ingredient_id' => 'ING001', 'quantity' => 2.149]])->assertOk()->json('consumption.ING001');

        $this->assertEqualsWithDelta(2.851, $used, 0.0001);
        $this->assertSame(['0.001', '2.149', '5.125'], DB::table('StockHistoryLog')->where('LogDate', '2026-10-28')->where('Ingredient_ID', 'ING001')->orderBy('Quantity')->pluck('Quantity')->all());
        $this->assertSame('0.126', DB::table('WasteLog')->value('QuantityWaste'));
        $this->assertSame(2.149, \App\Support\IngredientStock::currentLevels('ING001')->get('ING001'));
    }

    public function test_pcs_are_whole_numbers_and_kg_keeps_decimals(): void
    {
        DB::table('Ingredient')->where('Ingredient_ID', 'ING001')->update(['UnitOfMeasure' => 'pcs', 'MinimumTrigger' => 30]);
        DB::table('Ingredient')->where('Ingredient_ID', 'ING002')->update(['UnitOfMeasure' => 'kg']);
        $day = fn (float $pcs, float $kg) => [['ingredient_id' => 'ING001', 'quantity' => $pcs], ['ingredient_id' => 'ING002', 'quantity' => $kg]];

        $this->opening($day(60.5, 4.125))->assertUnprocessable();
        $this->opening($day(60, 4.125))->assertOk();
        $this->restock('ING001', 0.5)->assertUnprocessable();
        $this->restock('ING001', 5)->assertOk();
        $this->waste('ING001', 1.5)->assertUnprocessable();
        $this->waste('ING001', 3)->assertCreated();
        $this->waste('ING002', 0.125)->assertCreated();
        $this->closing($day(20.5, 1.25))->assertUnprocessable();
        $this->closing($day(20, 1.25))->assertOk();

        $page = fn (string $url) => preg_replace('/\s+/', ' ', strip_tags(str_replace('<td', ' <td', $this->actingAs($this->manager)->get($url)->assertOk()->getContent())));
        $inventory = $page('/inventory?date=2026-10-28');
        // Opening, restocks, closing, waste, consumed.
        $this->assertMatchesRegularExpression('/ pcs 60 5 20 3 42 /', $inventory);
        $this->assertMatchesRegularExpression('/ kg 4\.125 0\.000 1\.250 0\.125 2\.750 /', $inventory);
        $this->assertStringContainsString(' 20 pcs 30 pcs ', $inventory); // current stock and minimum
        $waste = $page('/analytics?category=waste&waste_period=weekly&waste_date=2026-10-28');
        $this->assertStringContainsString(' 3 pcs ', $waste);
        $this->assertStringContainsString(' 0.125 kg ', $waste);
        $this->actingAs($this->manager)->get('/inventory/ING001/edit')->assertOk()->assertSee('value="20"', false)->assertSee('value="30"', false);
    }

    public function test_decimal_stock_balance_is_accepted(): void
    {
        $this->opening([['ingredient_id' => 'ING001', 'quantity' => 0.1]])->assertOk();
        $this->restock('ING001', 0.2)->assertOk();
        $this->waste('ING001', 0.1)->assertCreated();
        $this->closing([['ingredient_id' => 'ING001', 'quantity' => 0.2]])->assertOk();
    }

    public function test_yesterdays_closing_is_shown_as_previous_closing(): void
    {
        DB::table('StockHistoryLog')->insert([
            'StockLog_ID' => 'SLG09999',
            'Ingredient_ID' => 'ING001',
            'LogDate' => now()->subDay()->toDateString(),
            'LogTime' => '22:00:00',
            'LogType' => 'Closing',
            'Quantity' => 7.5,
        ]);

        $this->assertMoney(7.5, $this->stockFor('ING001')['previousClosing']);
    }

    public function test_last_closing_is_shown_after_days_off(): void
    {
        $this->assertNull($this->stockFor('ING001')['previousClosingDate']);
        foreach ([['2026-10-20', 9], ['2026-10-24', 4]] as [$date, $quantity]) {
            DB::table('StockHistoryLog')->insert([
                'StockLog_ID' => 'T'.$quantity, 'Ingredient_ID' => 'ING001', 'LogDate' => $date, 'LogTime' => '00:24:00', 'LogType' => 'Closing', 'Quantity' => $quantity,
            ]);
        }
        $rice = $this->stockFor('ING001');
        $this->assertMoney(4, $rice['previousClosing']);
        $this->assertSame('2026-10-23', $rice['previousClosingDate']);
        $this->assertNull($rice['openingQty']);
        $this->assertNull($rice['closingQty']);
    }

    public function test_entries_before_2am_belong_to_the_previous_working_day(): void
    {
        $at = fn (string $time) => \Illuminate\Support\Carbon::setTestNow($time);

        $at('2026-10-27 16:30:00');
        $this->opening([['ingredient_id' => 'ING001', 'quantity' => 10]])->assertOk();
        $at('2026-10-27 23:50:00');
        $this->closing([['ingredient_id' => 'ING001', 'quantity' => 7]])->assertOk();

        // After midnight the hub still shows the 27th, and a recount replaces the 23:50 one.
        $at('2026-10-28 00:24:00');
        $this->assertMoney(10, $this->stockFor('ING001')['openingQty']);
        $this->restock('ING001', 2)->assertOk();
        $this->waste('ING001', 1)->assertCreated();
        $this->closing([['ingredient_id' => 'ING001', 'quantity' => 6]])
            ->assertOk()->assertJsonPath('consumption.ING001', 5);
        $closing = DB::table('StockHistoryLog')->where('LogType', 'Closing')->get();
        $this->assertCount(1, $closing);
        $this->assertSame('2026-10-28', $closing[0]->LogDate); // the real clock date is kept
        $this->assertDatabaseHas('WasteLog', ['LogDate' => '2026-10-27']);
        $this->assertMoney(6, \App\Support\IngredientStock::currentLevels()->get('ING001'));

        $at('2026-10-28 01:59:59');
        $this->assertMoney(6, $this->stockFor('ING001')['closingQty']);

        // From 2 AM it is the 28th.
        $at('2026-10-28 02:00:00');
        $stock = $this->stockFor('ING001');
        $this->assertNull($stock['openingQty']);
        $this->assertNull($stock['closingQty']);
        $this->assertMoney(6, $stock['previousClosing']);
        $this->closing([['ingredient_id' => 'ING001', 'quantity' => 6]])->assertUnprocessable();

        // The next night must not mix with the closing already dated the 28th.
        $at('2026-10-28 16:30:00');
        $this->opening([['ingredient_id' => 'ING001', 'quantity' => 9]])->assertOk();
        $this->assertMoney(9, \App\Support\IngredientStock::currentLevels()->get('ING001'));
        $at('2026-10-29 00:30:00');
        $this->closing([['ingredient_id' => 'ING001', 'quantity' => 4]])
            ->assertOk()->assertJsonPath('consumption.ING001', 5);

        $days = \App\Support\IngredientStock::dailyTotals('2026-10-27', '2026-10-29')->keyBy('date');
        $this->assertSame(['2026-10-27', '2026-10-28'], $days->keys()->all());
        $this->assertMoney(5, $days['2026-10-27']->consumption);
        $this->assertMoney(5, $days['2026-10-28']->consumption);
    }

    public function test_stock_endpoints_validate_their_input(): void
    {
        $this->opening([['ingredient_id' => 'ING999', 'quantity' => 1]])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('entries');

        $this->opening([['ingredient_id' => 'ING001', 'quantity' => -1]])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('entries.0.quantity');

        $this->restock('ING001', 0)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('quantity');

        $this->restock('ING999', 1)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('ingredient_id');
    }

    // ----------------------------------------------------------------- waste

    public function test_kitchen_can_log_waste(): void
    {
        $this->opening([['ingredient_id' => 'ING002', 'quantity' => 4]])->assertOk();

        $response = $this->waste('ING002', 1.5, 'Expired')->assertCreated()->json();

        $this->assertMatchesRegularExpression('/^WST\d{5}$/', $response['WasteLog_ID']);
        $this->assertSame('K001', $response['KitchenStaff_User_ID']);
        $this->assertSame('Expired', $response['Reason']);

        $this->assertDatabaseHas('WasteLog', [
            'WasteLog_ID' => $response['WasteLog_ID'],
            'Ingredient_ID' => 'ING002',
            'QuantityWaste' => 1.5,
            'LogDate' => now()->toDateString(),
        ]);

        $this->assertMoney(1.5, $this->stockFor('ING002')['wasteToday']);
    }

    public function test_waste_needs_an_opening_count_and_cannot_exceed_stock(): void
    {
        $this->waste('ING002', 1)->assertUnprocessable()->assertJsonValidationErrors('quantity');

        $this->opening([['ingredient_id' => 'ING002', 'quantity' => 4]])->assertOk();
        $this->waste('ING002', 4.5)->assertUnprocessable()->assertJsonValidationErrors('quantity');

        $this->assertSame(0, DB::table('WasteLog')->count());
    }

    public function test_waste_payload_is_validated(): void
    {
        $this->waste('ING001', 1, 'Because')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('reason');

        $this->waste('ING001', 0)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('quantity');

        $this->waste('ING999', 1)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('ingredient_id');

        $this->assertSame(0, DB::table('WasteLog')->count());
    }
}
