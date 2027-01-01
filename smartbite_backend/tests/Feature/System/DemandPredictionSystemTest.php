<?php

namespace Tests\Feature\System;

use Illuminate\Http\Client\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;
use Tests\SystemTestCase;

class DemandPredictionSystemTest extends SystemTestCase
{
    private int $logs = 0;

    /** Opening 10 at 16:30 and closing 10 - $used after midnight, the way the kitchen really saves them. */
    private function day(string $ingredientId, string $date, float $used): array
    {
        $log = fn (string $type, string $day, string $time, float $quantity) => [
            'StockLog_ID' => 'T'.++$this->logs, 'Ingredient_ID' => $ingredientId, 'LogDate' => $day,
            'LogTime' => $time, 'LogType' => $type, 'Quantity' => $quantity,
        ];

        return [
            $log('Opening', $date, '16:30:00', 10),
            $log('Closing', Carbon::parse($date)->addDay()->toDateString(), '00:24:00', 10 - $used),
        ];
    }

    /** @param  callable(int): float  $used  usage by day number */
    private function history(string $ingredientId, string $from, string $to, callable $used): void
    {
        $rows = [];
        for ($i = 0, $date = Carbon::parse($from); $date->toDateString() <= $to; $i++, $date->addDay()) {
            array_push($rows, ...$this->day($ingredientId, $date->toDateString(), $used($i)));
        }
        DB::table('StockHistoryLog')->insert($rows);
    }

    private function predict(string $date, int $operations = 1): TestResponse
    {
        return $this->actingAs($this->manager)->postJson('/demand-prediction/generate', ['target_date' => $date, 'operations' => $operations]);
    }

    private function fakeXgboost(array $predictions): void
    {
        config(['services.fastapi.url' => 'http://prediction.test']);
        Http::fake(['prediction.test/predict' => Http::response(['predictions' => $predictions])]);
    }

    public function test_next_operation_is_the_same_after_closing_and_the_next_morning(): void
    {
        DB::table('StockHistoryLog')->insert($this->day('ING001', '2026-10-27', 3));
        $page = function (string $time) {
            Carbon::setTestNow($time);

            return $this->actingAs($this->manager)->get('/demand-prediction')->assertOk()->viewData('nextOperation');
        };

        $this->assertSame('2026-10-28', $page('2026-10-28 00:30:00')); // closing for the 27th is saved
        $this->assertSame('2026-10-28', $page('2026-10-28 10:00:00')); // the next morning

        DB::table('StockHistoryLog')->where('LogType', 'Closing')->delete();
        $this->assertSame('2026-10-27', $page('2026-10-28 00:30:00')); // the 27th is not closed yet
    }

    public function test_xgboost_needs_three_months_and_others_use_the_seven_day_average(): void
    {
        $this->history('ING001', '2026-07-27', '2026-10-27', fn () => 4);
        // 8 days: the first one (9) is older than 7 days, so it must not count.
        $this->history('ING002', '2026-10-20', '2026-10-27', fn ($i) => $i === 0 ? 9 : 2);
        $this->fakeXgboost(['ING001' => 4.56]);

        $response = $this->predict('2026-10-28')->assertOk()->assertJsonPath('dataUpTo', '2026-10-27');
        $rows = collect($response->json('results'))->keyBy('Ingredient_ID');

        $this->assertMoney(4.56, $rows['ING001']['PredictedQuantity']);
        $this->assertFalse($rows['ING001']['UsedAverage']);
        $this->assertMoney(3.56, $rows['ING001']['RecommendedPurchaseAmount']); // 4.56 + minimum 5 - stock 6
        $this->assertMoney(2, $rows['ING002']['PredictedQuantity']);
        $this->assertTrue($rows['ING002']['UsedAverage']);
        $this->assertMoney(0, $rows['ING002']['RecommendedPurchaseAmount']); // 2 + minimum 2 - stock 8 is below 0

        Http::assertSentCount(1);
        Http::assertSent(fn (Request $request) => $request['target_date'] === '2026-10-28'
            && collect($request['usage'])->pluck('ingredient_id')->unique()->all() === ['ING001']
            && $request['usage'][0] == ['ingredient_id' => 'ING001', 'date' => '2026-07-27', 'quantity' => 4]);
        $this->assertDatabaseHas('DemandPrediction', [
            'Ingredient_ID' => 'ING001', 'TargetDate' => '2026-10-28', 'PredictedQuantity' => 4.56, 'RecommendedPurchaseAmount' => 3.56,
        ]);
        $this->assertSame(2, DB::table('DemandPrediction')->count());
    }

    public function test_next_seven_operations_are_one_total(): void
    {
        $this->history('ING001', '2026-07-20', '2026-10-27', fn () => 4);
        $this->history('ING002', '2026-10-26', '2026-10-27', fn () => 2);
        $this->fakeXgboost(['ING001' => 28.5]);

        $rows = collect($this->predict('2026-10-28', 7)->assertOk()->assertJsonPath('operations', 7)->json('results'))->keyBy('Ingredient_ID');
        $this->assertMoney(28.5, $rows['ING001']['PredictedQuantity']);
        $this->assertMoney(27.5, $rows['ING001']['RecommendedPurchaseAmount']); // 28.5 + minimum 5 - stock 6
        $this->assertMoney(14, $rows['ING002']['PredictedQuantity']); // 7 x its average of 2
        Http::assertSent(fn (Request $request) => $request['operations'] === 7 && $request['target_date'] === '2026-10-28');
        $this->assertDatabaseHas('DemandPrediction', ['Ingredient_ID' => 'ING001', 'TargetDate' => '2026-11-03', 'PredictedQuantity' => 28.5]);
        $this->predict('2026-10-28', 3)->assertUnprocessable();
    }

    public function test_seven_operations_separate_fresh_ingredients_and_also_show_the_next_operation(): void
    {
        DB::table('Category')->insert(['Category_ID' => 'CAT016', 'CategoryType' => 'Ingredient', 'CategoryName' => 'Bahan Mentah']);
        DB::table('Ingredient')->where('Ingredient_ID', 'ING002')->update(['Category_ID' => 'CAT016']);
        $ingredient = fn (string $id, string $category, string $name) => [
            'Ingredient_ID' => $id, 'Category_ID' => $category, 'IngredientName' => $name, 'UnitOfMeasure' => 'pcs', 'MinimumTrigger' => 1,
        ];
        DB::table('Ingredient')->insert([
            $ingredient('ING006', 'CAT016', 'Telur'), $ingredient('ING007', 'CAT016', 'Bawang Besar'), $ingredient('ING026', 'CAT002', 'Kuetiau'),
        ]);
        $this->history('ING001', '2026-07-20', '2026-10-27', fn () => 4);
        $this->history('ING002', '2026-07-20', '2026-10-27', fn () => 4);
        $this->history('ING006', '2026-10-26', '2026-10-27', fn () => 9.5); // too new for XGBoost
        config(['services.fastapi.url' => 'http://prediction.test']);
        Http::fake(['prediction.test/predict' => fn (Request $request) => Http::response([
            'predictions' => $request['operations'] === 7 ? ['ING001' => 28, 'ING002' => 30] : ['ING002' => 4.5],
        ])]);

        $rows = collect($this->predict('2026-10-28', 7)->assertOk()->json('results'))->keyBy('Ingredient_ID');

        $this->assertSame(['ING002', 'ING006', 'ING026'], $rows->where('BuyEveryDay', true)->keys()->sort()->values()->all());
        $this->assertNull($rows['ING001']['NextOperationPurchaseAmount']);
        $this->assertMoney(0.5, $rows['ING002']['NextOperationPurchaseAmount']); // 4.5 + minimum 2 - stock 6
        $this->assertMoney(26, $rows['ING002']['RecommendedPurchaseAmount']); // 30 + minimum 2 - stock 6
        $this->assertMoney(10, $rows['ING006']['NextOperationPurchaseAmount']); // average 9.5 + minimum 1 - stock 0.5
        $this->assertMoney(67, $rows['ING006']['RecommendedPurchaseAmount']); // 7 x 9.5 + minimum 1 - stock 0.5

        // Only the fresh ingredient is asked again, and only the 7-operation total is saved.
        Http::assertSentCount(2);
        Http::assertSent(fn (Request $request) => $request['operations'] === 1
            && collect($request['usage'])->pluck('ingredient_id')->unique()->all() === ['ING002']);
        $this->assertSame(1, DB::table('DemandPrediction')->where('Ingredient_ID', 'ING002')->count());
        $this->assertDatabaseHas('DemandPrediction', ['Ingredient_ID' => 'ING002', 'PredictedQuantity' => 30]);

        // The next operation alone stays one list.
        $this->assertFalse(collect($this->predict('2026-10-28')->assertOk()->json('results'))->contains('BuyEveryDay', true));
    }

    public function test_only_pieces_are_rounded_up_to_whole_numbers(): void
    {
        DB::table('Ingredient')->where('Ingredient_ID', 'ING002')->update(['UnitOfMeasure' => 'pcs', 'MinimumTrigger' => 5]);
        $this->history('ING001', '2026-10-21', '2026-10-27', fn () => 2.63);
        $this->history('ING002', '2026-10-21', '2026-10-27', fn () => 2.63);
        $buy = fn () => collect($this->predict('2026-10-28')->assertOk()->json('results'))->pluck('RecommendedPurchaseAmount', 'Ingredient_ID');

        // 2.63 predicted + 5 minimum - 7.37 stock = 0.26
        $this->assertMoney(0.26, $buy()['ING001']);
        $this->assertMoney(1, $buy()['ING002']);

        DB::table('Ingredient')->where('Ingredient_ID', 'ING002')->update(['MinimumTrigger' => 5.74]); // exactly 1.00
        $this->assertMoney(1, $buy()['ING002']);
    }

    public function test_one_day_short_of_three_months_still_uses_the_average(): void
    {
        Http::fake();
        $this->history('ING001', '2026-07-28', '2026-10-27', fn () => 4);

        $this->assertTrue(collect($this->predict('2026-10-28')->assertOk()->json('results'))->firstWhere('Ingredient_ID', 'ING001')['UsedAverage']);
        Http::assertNothingSent();
    }

    public function test_rarely_used_means_fewer_than_half_of_the_working_days(): void
    {
        $this->history('ING001', '2026-07-20', '2026-10-27', fn ($i) => $i % 3 === 0 ? 1 : 0);
        $this->history('ING002', '2026-07-20', '2026-10-27', fn ($i) => $i % 3 === 0 ? 0 : 1);
        $this->fakeXgboost(['ING001' => 0.33, 'ING002' => 0.67]);

        $rows = collect($this->predict('2026-10-28')->assertOk()->json('results'))->keyBy('Ingredient_ID');
        $this->assertTrue($rows['ING001']['RarelyUsed']);
        $this->assertFalse($rows['ING002']['RarelyUsed']);
    }

    public function test_past_dates_cannot_be_predicted(): void
    {
        DB::table('StockHistoryLog')->insert($this->day('ING001', '2026-10-27', 3));
        $this->predict('2026-10-27')->assertUnprocessable()
            ->assertJsonPath('message', 'Past dates cannot be predicted. Choose 2026-10-28 or later.');
        $this->predict('2026-10-28')->assertOk();

        // Today is also past once its closing is saved.
        Carbon::setTestNow('2026-10-29 00:30:00');
        DB::table('StockHistoryLog')->insert($this->day('ING001', '2026-10-28', 3));
        $this->predict('2026-10-28')->assertUnprocessable();
        $this->predict('2026-10-29')->assertOk();

        $this->actingAs($this->manager)->get('/demand-prediction')->assertSee('min="2026-10-29"', false);
    }

    public function test_service_problems_and_wrong_dates_save_nothing(): void
    {
        $this->history('ING001', '2026-07-20', '2026-10-27', fn () => 4);
        config(['services.fastapi.url' => 'http://prediction.test']);
        Http::fake(['prediction.test/predict' => Http::response(['detail' => 'not trained'], 503)]);
        $this->predict('2026-10-28')->assertStatus(503)->assertJsonPath('message', 'API Connection Failed');

        $this->predict('28/10/2026')->assertUnprocessable();
        $this->predict('2026-11-12')->assertUnprocessable(); // more than 14 days ahead

        $this->assertSame(0, DB::table('DemandPrediction')->count());
    }

    public function test_predicting_again_on_the_same_day_replaces_the_earlier_rows(): void
    {
        Carbon::setTestNow('2026-10-27 10:00:00');
        $this->predict('2026-10-28')->assertOk();
        $saved = DB::table('DemandPrediction')->count();
        $this->predict('2026-10-28')->assertOk();
        $this->assertSame($saved, DB::table('DemandPrediction')->count());

        $this->predict('2026-10-29')->assertOk(); // another date is kept separately
        $this->assertSame($saved * 2, DB::table('DemandPrediction')->count());
    }
}
