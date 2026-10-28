<?php

namespace App\Http\Controllers;

use App\Models\Ingredient;
use App\Models\StockHistoryLog;
use App\Models\WasteLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StockController extends Controller
{
    // Returns per-ingredient stock data for the Kitchen Staff stock hub.
    public function index()
    {
        $today = now()->toDateString();
        $yesterday = now()->subDay()->toDateString();

        $logsByIngredient = StockHistoryLog::whereIn('LogDate', [$today, $yesterday])
            ->get()
            ->groupBy('Ingredient_ID');

        $wasteByIngredient = WasteLog::where('LogDate', $today)
            ->get()
            ->groupBy('Ingredient_ID')
            ->map(fn ($logs) => (float) $logs->sum('QuantityWaste'));

        $ingredients = Ingredient::orderBy('IngredientName')->get()->map(function ($ingredient) use ($today, $yesterday, $logsByIngredient, $wasteByIngredient) {
            $logs = $logsByIngredient->get($ingredient->Ingredient_ID, collect());
            $logDate = fn ($l) => $l->LogDate->toDateString();

            return [
                'Ingredient_ID' => $ingredient->Ingredient_ID,
                'IngredientName' => $ingredient->IngredientName,
                'UnitOfMeasure' => $ingredient->UnitOfMeasure,
                'MinimumTrigger' => $ingredient->MinimumTrigger,
                'previousClosing' => $logs->first(fn ($l) => $l->LogType === 'Closing' && $logDate($l) === $yesterday)?->Quantity,
                'openingQty' => $logs->first(fn ($l) => $l->LogType === 'Opening' && $logDate($l) === $today)?->Quantity,
                'closingQty' => $logs->first(fn ($l) => $l->LogType === 'Closing' && $logDate($l) === $today)?->Quantity,
                'restockToday' => (float) $logs->filter(fn ($l) => $l->LogType === 'Restock' && $logDate($l) === $today)->sum('Quantity'),
                'wasteToday' => (float) ($wasteByIngredient->get($ingredient->Ingredient_ID) ?? 0),
            ];
        });

        return response()->json($ingredients);
    }

    // Bulk-saves today's Opening quantities.
    public function saveOpening(Request $request)
    {
        $validated = $request->validate([
            'entries' => 'required|array|min:1',
            'entries.*.ingredient_id' => 'required|exists:Ingredient,Ingredient_ID',
            'entries.*.quantity' => 'required|numeric|min:0',
        ]);

        foreach ($validated['entries'] as $entry) {
            $this->upsertLog($entry['ingredient_id'], 'Opening', $entry['quantity']);
        }

        return response()->json(['message' => 'Opening stock saved.']);
    }

    // Logs a mid-day restock entry.
    public function logRestock(Request $request)
    {
        $validated = $request->validate([
            'ingredient_id' => 'required|exists:Ingredient,Ingredient_ID',
            'quantity' => 'required|numeric|min:0.01',
        ]);

        $this->createLog($validated['ingredient_id'], 'Restock', $validated['quantity']);

        return response()->json(['message' => 'Restock logged.']);
    }

    // Bulk-saves Closing quantities and computes derived consumption.
    public function saveClosing(Request $request)
    {
        $validated = $request->validate([
            'entries' => 'required|array|min:1',
            'entries.*.ingredient_id' => 'required|exists:Ingredient,Ingredient_ID',
            'entries.*.quantity' => 'required|numeric',
        ]);

        $today = now()->toDateString();
        $consumption = [];

        foreach ($validated['entries'] as $entry) {
            $ingredientId = $entry['ingredient_id'];
            $closing = (float) $entry['quantity'];

            $opening = (float) (StockHistoryLog::where('Ingredient_ID', $ingredientId)
                ->where('LogType', 'Opening')->where('LogDate', $today)->value('Quantity') ?? 0);
            $restock = (float) StockHistoryLog::where('Ingredient_ID', $ingredientId)
                ->where('LogType', 'Restock')->where('LogDate', $today)->sum('Quantity');
            $waste = (float) WasteLog::where('Ingredient_ID', $ingredientId)->where('LogDate', $today)->sum('QuantityWaste');

            $maxAllowed = $opening + $restock;
            if ($closing < 0 || $closing > $maxAllowed) {
                return response()->json([
                    'message' => "Invalid Closing Quantity for {$ingredientId}: must be between 0 and {$maxAllowed}.",
                ], 422);
            }

            $this->upsertLog($ingredientId, 'Closing', $closing);

            // Clamp at 0 in case logged waste exceeds what's left.
            $consumption[$ingredientId] = max($opening + $restock - $closing - $waste, 0);
        }

        return response()->json(['message' => 'Closing stock saved.', 'consumption' => $consumption]);
    }

    private function upsertLog(string $ingredientId, string $logType, float $quantity): void
    {
        $today = now();
        $existing = StockHistoryLog::where('Ingredient_ID', $ingredientId)
            ->where('LogType', $logType)
            ->where('LogDate', $today->toDateString())
            ->first();

        if ($existing) {
            $existing->update(['Quantity' => $quantity]);

            return;
        }

        $this->createLog($ingredientId, $logType, $quantity);
    }

    private function createLog(string $ingredientId, string $logType, float $quantity): void
    {
        $today = now();

        StockHistoryLog::create([
            'StockLog_ID' => $this->nextStockLogId(),
            'Ingredient_ID' => $ingredientId,
            'LogDate' => $today->toDateString(),
            'LogTime' => $today->toTimeString(),
            'LogType' => $logType,
            'Quantity' => $quantity,
        ]);
    }

    // Generates the next stock log ID.
    private function nextStockLogId(): string
    {
        $number = DB::table('StockHistoryLog')
            ->whereRaw('"StockLog_ID" ~ ?', ['^SLG[0-9]+$'])
            ->selectRaw(
                'MAX(CAST(SUBSTRING("StockLog_ID" FROM 4) AS BIGINT)) AS max_id'
            )
            ->value('max_id');

        $nextNumber = ($number ?? 0) + 1;

        return 'SLG' . str_pad(
            (string) $nextNumber,
            5,
            '0',
            STR_PAD_LEFT
        );
    }
}
