<?php

namespace App\Support;

use Closure;
use Illuminate\Contracts\Database\Query\Expression;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

// All stock calculations: the current stock and the daily usage of each ingredient.
class IngredientStock
{
    /** The working day a StockHistoryLog row belongs to. LogDate/LogTime keep the real clock time. Same rule in export_from_db.py. */
    public const WORK_DATE = '(CASE WHEN "LogTime" < \'02:00:00\' THEN "LogDate" - 1 ELSE "LogDate" END)';

    // How an amount is shown: pcs are whole numbers, kg and L have 3 decimals.
    public static function format(float|string $quantity, ?string $unit): string
    {
        return number_format((float) $quantity, $unit === 'pcs' ? 0 : 3);
    }

    // Stops half pieces. The quantities are listed by ingredient ID.
    public static function assertWholePieces(array $quantities): void
    {
        $pieces = DB::table('Ingredient')->where('UnitOfMeasure', 'pcs')
            ->whereIn('Ingredient_ID', array_keys($quantities))->pluck('IngredientName', 'Ingredient_ID');
        foreach ($pieces as $id => $name) {
            if (fmod((float) $quantities[$id], 1) != 0) {
                throw ValidationException::withMessages(['quantity' => "$name is counted in pcs. Enter a whole number."]);
            }
        }
    }

    /** Current working day. Service runs past midnight, so anything before 2 AM is still the day before. */
    public static function workingDay(): Carbon
    {
        return WorkingDay::today();
    }

    // The same rule, ready to use in a query.
    public static function workDate(): Expression
    {
        return DB::raw(self::WORK_DATE);
    }

    /**
     * Saves a stock change, then checks that the day still adds up. If it does not, nothing is saved.
     * The ingredients are locked while saving, so two people cannot change the same one at once.
     */
    public static function recordChange(array $ids, string $date, Closure $save): mixed
    {
        return DB::transaction(function () use ($ids, $date, $save) {
            DB::table('Ingredient')->whereIn('Ingredient_ID', $ids)
                ->orderBy('Ingredient_ID')->lockForUpdate()->get();
            $result = $save();

            foreach (self::dailyTotals($date, $date)->whereIn('ingredient_id', $ids) as $day) {
                if ($day->closing !== null && $day->opening === null) {
                    throw ValidationException::withMessages([
                        'entries' => "Save opening stock for {$day->ingredient_id} before closing stock.",
                    ]);
                }
                if ($day->opening !== null && round($day->opening + $day->restocks - $day->waste - ($day->closing ?? 0), 3) < 0) {
                    throw ValidationException::withMessages([
                        'entries' => "Stock does not reconcile for {$day->ingredient_id}. Opening plus restocks must cover closing plus waste.",
                    ]);
                }
            }

            return $result;
        });
    }

    /**
     * Current stock = the last count + restocks - waste after that count.
     * A closing count already includes that day's restocks and waste. An opening count does not.
     */
    public static function currentLevels(?string $ingredientId = null): Collection
    {
        $today = self::workingDay()->toDateString();
        $workDate = self::WORK_DATE;
        $counts = DB::table('StockHistoryLog')->where(self::workDate(), '<=', $today)
            ->whereIn('LogType', ['Opening', 'Closing'])
            ->orderBy('Ingredient_ID')->orderByDesc(self::workDate())
            ->orderByRaw('CASE WHEN "LogType" = ? THEN 0 ELSE 1 END', ['Closing'])
            ->orderByDesc('LogDate')->orderByDesc('LogTime');
        $columns = "\"Ingredient_ID\", $workDate AS work_date, \"LogType\", \"Quantity\"";
        if ($ingredientId === null) {
            $counts->selectRaw("DISTINCT ON (\"Ingredient_ID\") $columns");
        } else {
            $counts->selectRaw($columns)->where('Ingredient_ID', $ingredientId)->limit(1);
        }

        // Waste has no time column: its LogDate is already the working day.
        $movements = fn ($table, $date = 'm."LogDate"') => DB::table($table.' as m')
            ->whereColumn('m.Ingredient_ID', 'c.Ingredient_ID')->whereRaw("$date <= ?", [$today])
            ->whereRaw("($date > c.work_date OR ($date = c.work_date AND c.\"LogType\" = ?))", ['Opening']);
        $levels = DB::query()->fromSub($counts, 'c')->select('c.Ingredient_ID', 'c.Quantity')
            ->selectSub($movements('StockHistoryLog', $workDate)->where('m.LogType', 'Restock')->selectRaw('SUM(m."Quantity")'), 'restocks')
            ->selectSub($movements('WasteLog')->selectRaw('SUM(m."QuantityWaste")'), 'waste');

        return $levels->get()->mapWithKeys(fn ($row) => [
            $row->Ingredient_ID => max(0, round($row->Quantity + $row->restocks - $row->waste, 3)),
        ]);
    }

    // Opening, restocks, closing, waste and usage (consumption) of each ingredient for each day.
    // Usage = opening + restocks - closing - waste. It is empty when there is no closing count.
    public static function dailyTotals(string $start, string $end, ?string $ingredientId = null): Collection
    {
        $workDate = self::WORK_DATE;
        $stock = DB::table('StockHistoryLog')->whereBetween(self::workDate(), [$start, $end])
            ->when($ingredientId, fn ($q) => $q->where('Ingredient_ID', $ingredientId))
            ->selectRaw("\"Ingredient_ID\", $workDate AS work_date")
            ->selectRaw('MAX("Quantity") FILTER (WHERE "LogType" = ?) AS opening', ['Opening'])
            ->selectRaw('SUM("Quantity") FILTER (WHERE "LogType" = ?) AS restocks', ['Restock'])
            ->selectRaw('MAX("Quantity") FILTER (WHERE "LogType" = ?) AS closing', ['Closing'])
            ->groupBy('Ingredient_ID', self::workDate());
        $waste = DB::table('WasteLog')->whereBetween('LogDate', [$start, $end])
            ->when($ingredientId, fn ($q) => $q->where('Ingredient_ID', $ingredientId))
            ->select('Ingredient_ID', 'LogDate')->selectRaw('SUM("QuantityWaste") AS waste')
            ->groupBy('Ingredient_ID', 'LogDate');

        return DB::query()->fromSub($stock, 's')
            ->joinSub($waste, 'w', fn ($join) => $join->on('w.Ingredient_ID', '=', 's.Ingredient_ID')
                ->on('w.LogDate', '=', 's.work_date'), null, null, 'full outer')
            ->selectRaw('COALESCE(s."Ingredient_ID", w."Ingredient_ID") AS ingredient_id, COALESCE(s.work_date, w."LogDate") AS date')
            ->selectRaw('opening, COALESCE(restocks, 0) AS restocks, closing, COALESCE(waste, 0) AS waste')
            ->selectRaw('CASE WHEN closing IS NOT NULL THEN GREATEST(0, COALESCE(opening, 0) + COALESCE(restocks, 0) - closing - COALESCE(waste, 0)) END AS consumption')
            ->orderBy('date')->get();
    }
}
