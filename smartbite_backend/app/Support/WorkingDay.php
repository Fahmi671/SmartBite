<?php

namespace App\Support;

use Illuminate\Contracts\Database\Query\Expression;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/** Service runs past midnight, so anything before 2 AM belongs to the day before. Saved dates keep the real clock time. */
class WorkingDay
{
    // Today's working day.
    public static function today(): Carbon
    {
        return now()->subHours(2)->startOfDay();
    }

    /** The working day of a saved date and time. */
    public static function of(string $date, string $time): string
    {
        return Carbon::parse($date)->setTimeFromTimeString($time)->subHours(2)->toDateString();
    }

    /** The same rule in SQL, for the "<prefix>Date" and "<prefix>Time" columns: Order, Payment or Log. */
    public static function column(string $prefix): Expression
    {
        return DB::raw("(CASE WHEN \"{$prefix}Time\" < '02:00:00' THEN \"{$prefix}Date\" - 1 ELSE \"{$prefix}Date\" END)");
    }
}
