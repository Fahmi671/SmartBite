<?php

namespace App\Services;

use App\Models\StockHistoryLog;
use App\Models\WasteLog;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;

class PredictionService
{
    // Minimum days of history required before trusting the ML model over the rolling average.
    private const MIN_HISTORY_DAYS = 7;

    public function hasSufficientHistory(string $ingredientId): bool
    {
        $daysWithClosing = StockHistoryLog::where('Ingredient_ID', $ingredientId)
            ->where('LogType', 'Closing')
            ->distinct('LogDate')
            ->count('LogDate');

        return $daysWithClosing >= self::MIN_HISTORY_DAYS;
    }

    // Computes the 7-day rolling average daily consumption rate.
    public function rollingAverage(string $ingredientId): float
    {
        $consumption = $this->dailyConsumption($ingredientId, 7);

        return $consumption->isEmpty() ? 0.0 : round($consumption->avg('quantity'), 2);
    }

    // Calls the external ML service for a predicted daily consumption rate; null on failure.
    public function predict(string $ingredientId): ?float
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
}
