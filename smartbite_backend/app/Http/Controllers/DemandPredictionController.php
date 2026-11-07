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
    // Minimum days of history required before trusting the ML model over the rolling average.
    private const MIN_HISTORY_DAYS = 7;

    public function index()
    {
        return view('Prediction.DemandPrediction');
    }

    public function generate(Request $request)
    {
        $validated = $request->validate([
            'days' => 'required|integer|in:1,7',
        ]);

        $targetDate = now()->addDays($validated['days'])->toDateString();
        $ingredients = Ingredient::orderBy('IngredientName')->get();
        $levels = IngredientStock::currentLevels();

        $results = [];
        $usedFallback = false;

        foreach ($ingredients as $ingredient) {
            if (! $this->hasSufficientHistory($ingredient->Ingredient_ID)) {
                // A1: Insufficient Historical Data — 7-day rolling average fallback.
                $dailyRate = $this->rollingAverage($ingredient->Ingredient_ID);
                $usedFallback = true;
            } else {
                $dailyRate = $this->predict($ingredient->Ingredient_ID);

                if ($dailyRate === null) {
                    // E1: API Connection Failure
                    return response()->json(['message' => 'API Connection Failed'], 503);
                }
            }

            $predictedQuantity = round(max($dailyRate, 0) * $validated['days'], 2);
            $mostRecentStock = $levels->get($ingredient->Ingredient_ID) ?? 0.0;
            $recommendedPurchase = max(round($predictedQuantity - $mostRecentStock, 2), 0);

            DemandPrediction::create([
                'Prediction_ID' => Ids::make('demand_prediction_id_seq', 'PRD', 5),
                'Ingredient_ID' => $ingredient->Ingredient_ID,
                'PredictionDate' => now()->toDateString(),
                'TargetDate' => $targetDate,
                'PredictedQuantity' => $predictedQuantity,
                'RecommendedPurchaseAmount' => $recommendedPurchase,
            ]);

            $results[] = [
                'Ingredient' => $ingredient->IngredientName,
                'Unit' => $ingredient->UnitOfMeasure,
                'CurrentStock' => $levels->get($ingredient->Ingredient_ID),
                'TargetDate' => $targetDate,
                'PredictedQuantity' => $predictedQuantity,
                'RecommendedPurchaseAmount' => $recommendedPurchase,
            ];
        }

        return response()->json(['results' => $results, 'usedFallback' => $usedFallback]);
    }

    private function hasSufficientHistory(string $ingredientId): bool
    {
        $daysWithClosing = StockHistoryLog::where('Ingredient_ID', $ingredientId)
            ->where('LogType', 'Closing')
            ->distinct('LogDate')
            ->count('LogDate');

        return $daysWithClosing >= self::MIN_HISTORY_DAYS;
    }

    // Computes the 7-day rolling average daily consumption rate.
    private function rollingAverage(string $ingredientId): float
    {
        $consumption = $this->dailyConsumption($ingredientId, 7);

        return $consumption->isEmpty() ? 0.0 : round($consumption->avg('quantity'), 2);
    }

    // Calls the external ML service for a predicted daily consumption rate; null on failure.
    private function predict(string $ingredientId): ?float
    {
        $url = config('services.fastapi.url');
        if (! $url) {
            return null;
        }

        try {
            $response = Http::timeout(5)->post(rtrim($url, '/').'/predict', [
                'ingredient_id' => $ingredientId,
                'history' => $this->dailyConsumption($ingredientId, 30)->values(),
            ]);

            return $response->successful() ? (float) $response->json('predicted_quantity') : null;
        } catch (ConnectionException) {
            return null;
        }
    }

    // Batch-fetches daily consumption history for an ingredient.
    private function dailyConsumption(string $ingredientId, int $days): Collection
    {
        $startDate = Carbon::today()->subDays($days)->toDateString();

        return IngredientStock::dailyTotals($startDate, Carbon::yesterday()->toDateString(), $ingredientId)
            ->whereNotNull('consumption')->map(fn ($row) => [
                'ingredient_id' => $ingredientId,
                'date' => $row->date,
                'quantity' => (float) $row->consumption,
            ])->values();
    }
}
