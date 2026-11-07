<?php

namespace App\Support;

use Closure;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class IngredientStock
{
    /** Serialize changes per ingredient and reject inconsistent daily counts atomically. */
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
                if ($day->opening !== null && round($day->opening + $day->restocks - $day->waste - ($day->closing ?? 0), 2) < 0) {
                    throw ValidationException::withMessages([
                        'entries' => "Stock does not reconcile for {$day->ingredient_id}. Opening plus restocks must cover closing plus waste.",
                    ]);
                }
            }

            return $result;
        });
    }

    /** A closing count includes that day's movements. Opening counts precede them. */
    public static function currentLevels(?string $ingredientId = null): Collection
    {
        $today = today()->toDateString();
        $counts = DB::table('StockHistoryLog')->where('LogDate', '<=', $today)
            ->whereIn('LogType', ['Opening', 'Closing'])
            ->orderBy('Ingredient_ID')->orderByDesc('LogDate')
            ->orderByRaw('CASE WHEN "LogType" = ? THEN 0 ELSE 1 END', ['Closing'])
            ->orderByDesc('LogTime');
        if ($ingredientId === null) {
            $counts->selectRaw('DISTINCT ON ("Ingredient_ID") "Ingredient_ID", "LogDate", "LogType", "Quantity"');
        } else {
            $counts->where('Ingredient_ID', $ingredientId)->limit(1);
        }

        $movements = fn ($table) => DB::table($table.' as m')
            ->whereColumn('m.Ingredient_ID', 'c.Ingredient_ID')->where('m.LogDate', '<=', $today)
            ->whereRaw('(m."LogDate" > c."LogDate" OR (m."LogDate" = c."LogDate" AND c."LogType" = ?))', ['Opening']);
        $levels = DB::query()->fromSub($counts, 'c')->select('c.Ingredient_ID', 'c.Quantity')
            ->selectSub($movements('StockHistoryLog')->where('m.LogType', 'Restock')->selectRaw('SUM(m."Quantity")'), 'restocks')
            ->selectSub($movements('WasteLog')->selectRaw('SUM(m."QuantityWaste")'), 'waste');

        return $levels->get()->mapWithKeys(fn ($row) => [
            $row->Ingredient_ID => max(0, round($row->Quantity + $row->restocks - $row->waste, 2)),
        ]);
    }

    public static function dailyTotals(string $start, string $end, ?string $ingredientId = null): Collection
    {
        $stock = DB::table('StockHistoryLog')->whereBetween('LogDate', [$start, $end])
            ->when($ingredientId, fn ($q) => $q->where('Ingredient_ID', $ingredientId))
            ->select('Ingredient_ID', 'LogDate')
            ->selectRaw('MAX("Quantity") FILTER (WHERE "LogType" = ?) AS opening', ['Opening'])
            ->selectRaw('SUM("Quantity") FILTER (WHERE "LogType" = ?) AS restocks', ['Restock'])
            ->selectRaw('MAX("Quantity") FILTER (WHERE "LogType" = ?) AS closing', ['Closing'])
            ->groupBy('Ingredient_ID', 'LogDate');
        $waste = DB::table('WasteLog')->whereBetween('LogDate', [$start, $end])
            ->when($ingredientId, fn ($q) => $q->where('Ingredient_ID', $ingredientId))
            ->select('Ingredient_ID', 'LogDate')->selectRaw('SUM("QuantityWaste") AS waste')
            ->groupBy('Ingredient_ID', 'LogDate');

        return DB::query()->fromSub($stock, 's')
            ->joinSub($waste, 'w', fn ($join) => $join->on('w.Ingredient_ID', '=', 's.Ingredient_ID')
                ->on('w.LogDate', '=', 's.LogDate'), null, null, 'full outer')
            ->selectRaw('COALESCE(s."Ingredient_ID", w."Ingredient_ID") AS ingredient_id, COALESCE(s."LogDate", w."LogDate") AS date')
            ->selectRaw('opening, COALESCE(restocks, 0) AS restocks, closing, COALESCE(waste, 0) AS waste')
            ->selectRaw('CASE WHEN closing IS NOT NULL THEN GREATEST(0, COALESCE(opening, 0) + COALESCE(restocks, 0) - closing - COALESCE(waste, 0)) END AS consumption')
            ->orderBy('date')->get();
    }
}
