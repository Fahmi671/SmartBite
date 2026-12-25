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

// Records the daily stock counts for the kitchen staff app.
class StockController extends Controller
{
    // Returns per-ingredient stock data for the Kitchen Staff stock hub.
    public function index()
    {
        $today = IngredientStock::workingDay()->toDateString();

        $logsByIngredient = StockHistoryLog::where(IngredientStock::workDate(), $today)
            ->get()
            ->groupBy('Ingredient_ID');

        // The last closing before today, even after days off or a missed closing.
        $lastClosings = StockHistoryLog::selectRaw('DISTINCT ON ("Ingredient_ID") "Ingredient_ID", "Quantity", '.IngredientStock::WORK_DATE.' AS work_date')
            ->where('LogType', 'Closing')->where(IngredientStock::workDate(), '<', $today)
            ->orderBy('Ingredient_ID')->orderByDesc(IngredientStock::workDate())
            ->orderByDesc('LogDate')->orderByDesc('LogTime')
            ->get()->keyBy('Ingredient_ID');

        $wasteByIngredient = WasteLog::where('LogDate', $today)
            ->get()
            ->groupBy('Ingredient_ID')
            ->map(fn ($logs) => (float) $logs->sum('QuantityWaste'));

        $ingredients = Ingredient::orderBy('Category_ID')->orderBy('Ingredient_ID')->get()->map(function ($ingredient) use ($logsByIngredient, $lastClosings, $wasteByIngredient) {
            $logs = $logsByIngredient->get($ingredient->Ingredient_ID, collect());
            $lastClosing = $lastClosings->get($ingredient->Ingredient_ID);

            return [
                'Ingredient_ID' => $ingredient->Ingredient_ID,
                'IngredientName' => $ingredient->IngredientName,
                'UnitOfMeasure' => $ingredient->UnitOfMeasure,
                'MinimumTrigger' => $ingredient->MinimumTrigger,
                'previousClosing' => $lastClosing?->Quantity,
                'previousClosingDate' => $lastClosing?->work_date,
                'openingQty' => $logs->firstWhere('LogType', 'Opening')?->Quantity,
                'closingQty' => $logs->firstWhere('LogType', 'Closing')?->Quantity,
                'restockToday' => (float) $logs->where('LogType', 'Restock')->sum('Quantity'),
                'wasteToday' => (float) ($wasteByIngredient->get($ingredient->Ingredient_ID) ?? 0),
            ];
        });

        return response()->json($ingredients);
    }

    // Saves today's opening count of every ingredient.
    public function saveOpening(Request $request)
    {
        $validated = $request->validate([
            'entries' => 'required|array|min:1',
            'entries.*.ingredient_id' => 'required|string|distinct',
            'entries.*.quantity' => 'required|numeric|min:0|max:999999.99',
        ], ['entries.*.quantity.max' => 'A stock quantity is too high.']);

        $entries = $validated['entries'];
        $ids = array_column($entries, 'ingredient_id');
        $this->assertIngredientsExist($ids);
        IngredientStock::assertWholePieces(array_column($entries, 'quantity', 'ingredient_id'));

        $today = IngredientStock::workingDay()->toDateString();
        $now = now();

        // Saving again replaces today's opening counts, so there is only one per ingredient.
        IngredientStock::recordChange($ids, $today, function () use ($ids, $entries, $today, $now) {
            StockHistoryLog::whereIn('Ingredient_ID', $ids)
                ->where('LogType', 'Opening')
                ->where(IngredientStock::workDate(), $today)
                ->delete();

            $logIds = Ids::makeMany('stock_log_id_seq', 'SLG', 5, count($entries));

            DB::table('StockHistoryLog')->insert(array_map(fn ($entry, $logId) => [
                'StockLog_ID' => $logId,
                'Ingredient_ID' => $entry['ingredient_id'],
                'LogDate' => $now->toDateString(),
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
            'quantity' => 'required|numeric|min:0.001|max:999999.99',
        ], ['quantity.max' => 'The quantity is too high.']);

        IngredientStock::assertWholePieces([$validated['ingredient_id'] => $validated['quantity']]);
        $this->createLog($validated['ingredient_id'], 'Restock', $validated['quantity']);

        return response()->json(['message' => 'Restock logged.']);
    }

    // Saves today's closing count of every ingredient, and works out how much was used.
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
        IngredientStock::assertWholePieces(array_column($entries, 'quantity', 'ingredient_id'));

        $today = IngredientStock::workingDay()->toDateString();

        return IngredientStock::recordChange($ids, $today, function () use ($entries, $ids, $today) {
            // Get today's opening, restock and waste of every ingredient.
            $opening = [];
            $restock = [];
            $logs = StockHistoryLog::whereIn('Ingredient_ID', $ids)
                ->where(IngredientStock::workDate(), $today)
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

                $maxAllowed = round($openingQty + $restockQty - $wasteQty, 3);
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

                // Used today = opening + restock - closing - waste.
                $consumption[$ingredientId] = round($openingQty + $restockQty - $closing - $wasteQty, 3);
                $rows[] = [
                    'StockLog_ID' => null,
                    'Ingredient_ID' => $ingredientId,
                    'LogDate' => $now->toDateString(),
                    'LogTime' => $now->toTimeString(),
                    'LogType' => 'Closing',
                    'Quantity' => $closing,
                ];
            }

            StockHistoryLog::whereIn('Ingredient_ID', $ids)
                ->where('LogType', 'Closing')
                ->where(IngredientStock::workDate(), $today)
                ->delete();

            $logIds = Ids::makeMany('stock_log_id_seq', 'SLG', 5, count($rows));
            foreach ($rows as $index => $row) {
                $rows[$index]['StockLog_ID'] = $logIds[$index];
            }

            DB::table('StockHistoryLog')->insert($rows);

            return response()->json(['message' => 'Closing stock saved.', 'consumption' => $consumption]);
        });
    }

    // Saves one stock entry with the current date and time.
    private function createLog(string $ingredientId, string $logType, float $quantity): void
    {
        $today = now();

        IngredientStock::recordChange([$ingredientId], IngredientStock::workingDay()->toDateString(), function () use ($ingredientId, $logType, $quantity, $today) {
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
