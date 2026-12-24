<?php

namespace App\Http\Controllers;

use App\Models\DemandPrediction;
use App\Models\Ingredient;
use App\Models\StockHistoryLog;
use App\Support\Ids;
use App\Support\IngredientStock;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;

class DemandPredictionController extends Controller
{
    // XGBoost is used once an ingredient has this much history. Before that: its 7-day average.
    private const MONTHS_FOR_XGBOOST = 3;

    private const MAX_DAYS_AHEAD = 14;

    public function index()
    {
        return view('Prediction.DemandPrediction', [
            'nextOperation' => $this->nextOperation()->toDateString(),
            'lastDate' => $this->lastAllowedDate(),
        ]);
    }

    // Predicts the next operation, or the total of the next 7, for every ingredient. Uses only the usage before it.
    public function generate(Request $request)
    {
        $validated = $request->validate([
            'operations' => 'required|integer|in:1,7',
            'target_date' => [
                'required', 'date_format:Y-m-d',
                'after_or_equal:'.$this->nextOperation()->toDateString(), 'before_or_equal:'.$this->lastAllowedDate(),
            ],
        ], ['target_date.after_or_equal' => 'Past dates cannot be predicted. Choose :date or later.']);
        $targetDate = $validated['target_date'];
        $operations = (int) $validated['operations'];
        $dayBefore = Carbon::parse($targetDate)->subDay()->toDateString();

        $ingredients = Ingredient::orderBy('IngredientName')->get();
        $usage = $this->usageUntil($dayBefore);

        // Ingredients with enough history go to XGBoost in one request.
        $established = $usage->filter(fn ($days) => $this->hasEnoughHistory($days));
        $predictions = $established->isEmpty() ? [] : $this->askXgboost($targetDate, $operations, $established->flatten(1));
        if ($predictions === null) {
            return response()->json(['message' => 'API Connection Failed'], 503);
        }
        $levels = IngredientStock::currentLevels();

        $results = $ingredients->map(function ($ingredient) use ($usage, $established, $predictions, $levels, $operations) {
            $id = $ingredient->Ingredient_ID;
            $days = $usage->get($id, collect());
            $xgboost = $predictions[$id] ?? null;
            $predicted = round($xgboost ?? ($days->take(-7)->avg('quantity') ?? 0) * $operations, 2);
            $minimum = (float) $ingredient->MinimumTrigger;
            $stock = $levels->get($id);
            $buy = max(round($predicted + $minimum - ($stock ?? 0), 2), 0);

            return [
                'Ingredient_ID' => $id,
                'Ingredient' => $ingredient->IngredientName,
                'Unit' => $ingredient->UnitOfMeasure,
                'PredictedQuantity' => $predicted,
                'MinimumTrigger' => $minimum,
                'CurrentStock' => $stock,
                'RecommendedPurchaseAmount' => $ingredient->UnitOfMeasure === 'pcs' ? ceil($buy) : $buy, // only whole pieces can be bought
                'UsedAverage' => $xgboost === null,
                'RarelyUsed' => $established->has($id) && $this->isRarelyUsed($days),
            ];
        });

        // TargetDate is the last date covered.
        $this->save($results, Carbon::parse($targetDate)->addDays($operations - 1)->toDateString());

        return response()->json([
            'operations' => $operations,
            'targetDate' => $targetDate,
            'dataUpTo' => $usage->flatten(1)->max('date'),
            'results' => $results,
        ]);
    }

    // The next operation to prepare for: today, or the day after once today's closing is saved.
    private function nextOperation(): Carbon
    {
        $today = IngredientStock::workingDay();
        $isClosed = StockHistoryLog::where('LogType', 'Closing')
            ->where(IngredientStock::workDate(), $today->toDateString())->exists();

        return $isClosed ? $today->addDay() : $today;
    }

    private function lastAllowedDate(): string
    {
        return IngredientStock::workingDay()->addDays(self::MAX_DAYS_AHEAD)->toDateString();
    }

    /** Daily usage per ingredient, oldest first: the 6 months up to the last closing count before the target date. */
    private function usageUntil(string $end): Collection
    {
        $lastClosing = StockHistoryLog::where('LogType', 'Closing')
            ->where(IngredientStock::workDate(), '<=', $end)->max(IngredientStock::workDate());
        if ($lastClosing === null) {
            return collect();
        }

        return IngredientStock::dailyTotals(Carbon::parse($lastClosing)->subMonths(6)->toDateString(), $lastClosing)
            ->whereNotNull('consumption')
            ->map(fn ($day) => [
                'ingredient_id' => $day->ingredient_id,
                'date' => $day->date,
                'quantity' => (float) $day->consumption,
            ])
            ->groupBy('ingredient_id');
    }

    private function hasEnoughHistory(Collection $days): bool
    {
        return $days->first()['date'] <= $this->monthsBefore($days->last()['date']);
    }

    // Used on fewer than half of the working days in the last 3 months.
    private function isRarelyUsed(Collection $days): bool
    {
        $recent = $days->where('date', '>', $this->monthsBefore($days->last()['date']));

        return $recent->where('quantity', '>', 0)->count() < $recent->count() / 2;
    }

    private function monthsBefore(string $date): string
    {
        return Carbon::parse($date)->subMonthsNoOverflow(self::MONTHS_FOR_XGBOOST)->toDateString();
    }

    /** Predicted quantity per ingredient ID, or null when the prediction service cannot answer. */
    private function askXgboost(string $targetDate, int $operations, Collection $usage): ?array
    {
        $url = config('services.fastapi.url');
        if (! $url) {
            return null;
        }

        try {
            $response = Http::timeout(30)->post(rtrim($url, '/').'/predict', [
                'target_date' => $targetDate,
                'operations' => $operations,
                'usage' => $usage->values(),
            ]);

            return $response->successful() ? $response->json('predictions') : null;
        } catch (ConnectionException) {
            return null;
        }
    }

    private function save(Collection $results, string $targetDate): void
    {
        $ids = Ids::makeMany('demand_prediction_id_seq', 'PRD', 5, $results->count());

        DemandPrediction::insert($results->values()->map(fn ($row, $i) => [
            'Prediction_ID' => $ids[$i],
            'Ingredient_ID' => $row['Ingredient_ID'],
            'PredictionDate' => now()->toDateString(),
            'TargetDate' => $targetDate,
            'PredictedQuantity' => $row['PredictedQuantity'],
            'RecommendedPurchaseAmount' => $row['RecommendedPurchaseAmount'],
        ])->all());
    }
}
