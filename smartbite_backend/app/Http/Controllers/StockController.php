<?php

namespace App\Http\Controllers;

use App\Models\Ingredient;
use App\Models\StockHistoryLog;
use App\Models\WasteLog;
use App\Support\Ids;
use App\Support\IngredientStock;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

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
            'entries.*.ingredient_id' => 'required|string|distinct',
            'entries.*.quantity' => 'required|numeric|min:0',
        ]);

        $entries = $validated['entries'];
        $ids = array_column($entries, 'ingredient_id');
        $this->assertIngredientsExist($ids);

        $today = now()->toDateString();
        $now = now();

        // Replace today's Opening rows in one delete + one bulk insert. The old
        // per-entry SELECT-then-write loop cost a full round trip per ingredient.
        IngredientStock::recordChange($ids, $today, function () use ($ids, $entries, $today, $now) {
            StockHistoryLog::whereIn('Ingredient_ID', $ids)
                ->where('LogType', 'Opening')
                ->where('LogDate', $today)
                ->delete();

            $logIds = Ids::makeMany('stock_log_id_seq', 'SLG', 5, count($entries));

            DB::table('StockHistoryLog')->insert(array_map(fn ($entry, $logId) => [
                'StockLog_ID' => $logId,
                'Ingredient_ID' => $entry['ingredient_id'],
                'LogDate' => $today,
                'LogTime' => $now->toTimeString(),
                'LogType' => 'Opening',
                'Quantity' => $entry['quantity'],
            ], $entries, $logIds));
        });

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
            'entries.*.ingredient_id' => 'required|string|distinct',
            'entries.*.quantity' => 'required|numeric',
        ]);

        $entries = $validated['entries'];
        $ids = array_values(array_unique(array_column($entries, 'ingredient_id')));
        $this->assertIngredientsExist($ids);

        $today = now()->toDateString();

        return IngredientStock::recordChange($ids, $today, function () use ($entries, $ids, $today) {
            // One query for every Opening/Restock row and one for every Waste row,
            // instead of three queries per ingredient inside the loop.
            $opening = [];
            $restock = [];
            $logs = StockHistoryLog::whereIn('Ingredient_ID', $ids)
                ->where('LogDate', $today)
                ->get(['Ingredient_ID', 'LogType', 'Quantity']);

            foreach ($logs as $log) {
                if ($log->LogType === 'Opening') {
                    $opening[$log->Ingredient_ID] = (float) $log->Quantity;
                } elseif ($log->LogType === 'Restock') {
                    $restock[$log->Ingredient_ID] = ($restock[$log->Ingredient_ID] ?? 0) + (float) $log->Quantity;
                }
            }

            $waste = WasteLog::whereIn('Ingredient_ID', $ids)
                ->where('LogDate', $today)
                ->get()
                ->groupBy('Ingredient_ID')
                ->map(fn ($rows) => (float) $rows->sum('QuantityWaste'));

            $consumption = [];
            $rows = [];
            $now = now();

            // Validate everything before writing anything, so a bad entry can't
            // leave today's Closing rows half-saved.
            foreach ($entries as $entry) {
                $ingredientId = $entry['ingredient_id'];
                $closing = (float) $entry['quantity'];
                if (! array_key_exists($ingredientId, $opening)) {
                    throw ValidationException::withMessages([
                        'entries' => "Save opening stock for {$ingredientId} before closing stock.",
                    ]);
                }
                $openingQty = $opening[$ingredientId];
                $restockQty = $restock[$ingredientId] ?? 0.0;
                $wasteQty = (float) ($waste[$ingredientId] ?? 0.0);

                $maxAllowed = round($openingQty + $restockQty - $wasteQty, 2);
                if ($maxAllowed < 0) {
                    throw ValidationException::withMessages([
                        'entries' => "Logged waste exceeds opening plus restocks for {$ingredientId}. Check the stock entries before closing.",
                    ]);
                }
                if ($closing < 0 || $closing > $maxAllowed) {
                    return response()->json([
                        'message' => "Invalid Closing Quantity for {$ingredientId}: opening plus restocks minus waste allows a closing count between 0 and {$maxAllowed}.",
                    ], 422);
                }

                $consumption[$ingredientId] = round($openingQty + $restockQty - $closing - $wasteQty, 2);
                $rows[] = [
                    'StockLog_ID' => null,
                    'Ingredient_ID' => $ingredientId,
                    'LogDate' => $today,
                    'LogTime' => $now->toTimeString(),
                    'LogType' => 'Closing',
                    'Quantity' => $closing,
                ];
            }

            StockHistoryLog::whereIn('Ingredient_ID', $ids)
                ->where('LogType', 'Closing')
                ->where('LogDate', $today)
                ->delete();

            $logIds = Ids::makeMany('stock_log_id_seq', 'SLG', 5, count($rows));
            foreach ($rows as $index => $row) {
                $rows[$index]['StockLog_ID'] = $logIds[$index];
            }

            DB::table('StockHistoryLog')->insert($rows);

            return response()->json(['message' => 'Closing stock saved.', 'consumption' => $consumption]);
        });
    }

    private function createLog(string $ingredientId, string $logType, float $quantity): void
    {
        $today = now();

        IngredientStock::recordChange([$ingredientId], $today->toDateString(), function () use ($ingredientId, $logType, $quantity, $today) {
            StockHistoryLog::create([
                'StockLog_ID' => Ids::make('stock_log_id_seq', 'SLG', 5),
                'Ingredient_ID' => $ingredientId,
                'LogDate' => $today->toDateString(),
                'LogTime' => $today->toTimeString(),
                'LogType' => $logType,
                'Quantity' => $quantity,
            ]);
        });
    }

    // One query for the whole batch instead of Laravel's per-row `exists` rule.
    private function assertIngredientsExist(array $ids): void
    {
        $unique = array_values(array_unique($ids));
        $found = Ingredient::whereIn('Ingredient_ID', $unique)->pluck('Ingredient_ID')->all();
        $missing = array_values(array_diff($unique, $found));

        if ($missing) {
            throw ValidationException::withMessages([
                'entries' => 'Unknown ingredient(s): '.implode(', ', $missing).'.',
            ]);
        }
    }
}
