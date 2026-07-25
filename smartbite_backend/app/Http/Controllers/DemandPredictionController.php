<?php

namespace App\Http\Controllers;

use App\Models\DemandPrediction;
use App\Models\Ingredient;
use App\Models\StockHistoryLog;
use App\Services\PredictionService;
use App\Support\SequentialId;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class DemandPredictionController extends Controller
{
    public function index()
    {
        return view('Prediction.DemandPrediction');
    }

    public function generate(Request $request, PredictionService $predictionService)
    {
        $validated = $request->validate([
            'days' => 'required|integer|in:1,7',
        ]);

        $targetDate = now()->addDays($validated['days'])->toDateString();
        $ingredients = Ingredient::orderBy('IngredientName')->get();

        // Batch-fetch stock logs needed by mostRecentStock() below.
        $today = now()->toDateString();
        $todaysOpeningByIngredient = StockHistoryLog::where('LogType', 'Opening')->where('LogDate', $today)
            ->get()->keyBy('Ingredient_ID');
        $latestClosingByIngredient = StockHistoryLog::where('LogType', 'Closing')
            ->orderByDesc('LogDate')
            ->get()
            ->groupBy('Ingredient_ID')
            ->map(fn ($logs) => $logs->first());

        $results = [];
        $usedFallback = false;

        foreach ($ingredients as $ingredient) {
            if (! $predictionService->hasSufficientHistory($ingredient->Ingredient_ID)) {
                // A1: Insufficient Historical Data — 7-day rolling average fallback.
                $dailyRate = $predictionService->rollingAverage($ingredient->Ingredient_ID);
                $usedFallback = true;
            } else {
                $dailyRate = $predictionService->predict($ingredient->Ingredient_ID);

                if ($dailyRate === null) {
                    // E1: API Connection Failure
                    return response()->json(['message' => 'API Connection Failed'], 503);
                }
            }

            $predictedQuantity = round(max($dailyRate, 0) * $validated['days'], 2);
            $mostRecentStock = $this->mostRecentStock($ingredient->Ingredient_ID, $todaysOpeningByIngredient, $latestClosingByIngredient);
            $recommendedPurchase = max(round($predictedQuantity - $mostRecentStock, 2), 0);

            DemandPrediction::create([
                'Prediction_ID' => $this->nextPredictionId(),
                'Ingredient_ID' => $ingredient->Ingredient_ID,
                'PredictionDate' => now()->toDateString(),
                'TargetDate' => $targetDate,
                'PredictedQuantity' => $predictedQuantity,
                'RecommendedPurchaseAmount' => $recommendedPurchase,
            ]);

            $results[] = [
                'Ingredient' => $ingredient->IngredientName,
                'Unit' => $ingredient->UnitOfMeasure,
                'TargetDate' => $targetDate,
                'PredictedQuantity' => $predictedQuantity,
                'RecommendedPurchaseAmount' => $recommendedPurchase,
            ];
        }

        return response()->json(['results' => $results, 'usedFallback' => $usedFallback]);
    }

    private function mostRecentStock(
        string $ingredientId,
        Collection $todaysOpeningByIngredient,
        Collection $latestClosingByIngredient
    ): float {
        $opening = $todaysOpeningByIngredient->get($ingredientId)?->Quantity;
        if ($opening !== null) {
            return (float) $opening;
        }

        return (float) ($latestClosingByIngredient->get($ingredientId)?->Quantity ?? 0);
    }

    // Generates the next demand prediction ID.
    private function nextPredictionId(): string
    {
        return SequentialId::next('demand_prediction_id_seq', 'PRD', 5);
    }
}
