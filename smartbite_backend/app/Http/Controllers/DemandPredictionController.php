<?php

namespace App\Http\Controllers;

use App\Models\DemandPrediction;
use App\Models\Ingredient;
use App\Models\StockHistoryLog;
use App\Models\WasteLog;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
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
        [$openingToday, $latestClosing] = $this->fetchStockLevels();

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
            $mostRecentStock = $this->currentStock($ingredient->Ingredient_ID, $openingToday, $latestClosing) ?? 0.0;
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

        $logsByDate = StockHistoryLog::where('Ingredient_ID', $ingredientId)
            ->where('LogDate', '>=', $startDate)
            ->get()
            ->groupBy(fn ($log) => Carbon::parse($log->LogDate)->toDateString());

        $wasteByDate = WasteLog::where('Ingredient_ID', $ingredientId)
            ->where('LogDate', '>=', $startDate)
            ->get()
            ->groupBy(fn ($log) => Carbon::parse($log->LogDate)->toDateString())
            ->map(fn ($logs) => (float) $logs->sum('QuantityWaste'));

        $results = collect();

        for ($i = $days; $i >= 1; $i--) {
            $date = Carbon::today()->subDays($i)->toDateString();
            $dayLogs = $logsByDate->get($date, collect());

            $closing = $dayLogs->firstWhere('LogType', 'Closing');
            if ($closing === null) {
                continue;
            }

            $opening = (float) ($dayLogs->firstWhere('LogType', 'Opening')->Quantity ?? 0);
            $restock = (float) $dayLogs->where('LogType', 'Restock')->sum('Quantity');
            $waste = (float) $wasteByDate->get($date, 0.0);

            // Clamp at 0 to avoid negative demand values.
            $quantity = max($opening + $restock - (float) $closing->Quantity - $waste, 0);

            $results->push([
                'ingredient_id' => $ingredientId,
                'date' => $date,
                'quantity' => round($quantity, 2),
            ]);
        }

        return $results;
    }

    // One batch fetch for every ingredient's stock level at once (2 queries total).
    private function fetchStockLevels(): array
    {
        $openingToday = StockHistoryLog::where('LogType', 'Opening')->where('LogDate', now()->toDateString())
            ->get()->keyBy('Ingredient_ID');

        $latestClosing = StockHistoryLog::where('LogType', 'Closing')
            ->orderByDesc('LogDate')
            ->get()
            ->groupBy('Ingredient_ID')
            ->map(fn ($logs) => $logs->first());

        return [$openingToday, $latestClosing];
    }

    // Current known stock: today's Opening if logged, else the most recent Closing on record, else null.
    private function currentStock(string $ingredientId, Collection $openingToday, Collection $latestClosing): ?float
    {
        $opening = $openingToday->get($ingredientId)?->Quantity;
        if ($opening !== null) {
            return (float) $opening;
        }

        $closing = $latestClosing->get($ingredientId)?->Quantity;

        return $closing !== null ? (float) $closing : null;
    }

    // Generates the next demand prediction ID.
    private function nextPredictionId(): string
    {
        $number = DB::table('DemandPrediction')
            ->whereRaw('"Prediction_ID" ~ ?', ['^PRD[0-9]+$'])
            ->selectRaw(
                'MAX(CAST(SUBSTRING("Prediction_ID" FROM 4) AS BIGINT)) AS max_id'
            )
            ->value('max_id');

        $nextNumber = ($number ?? 0) + 1;

        return 'PRD' . str_pad(
            (string) $nextNumber,
            5,
            '0',
            STR_PAD_LEFT
        );
    }
}
