<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * Prefixed IDs (CAT001, PAY00042, ...) come from Postgres sequences, never from
 * "SELECT MAX(id)+1" in PHP: that is a read followed by a write, so two
 * concurrent requests can pick the same number and one of them crashes with a
 * duplicate key. nextval() is atomic.
 *
 * Numbers can skip when a transaction rolls back. That is harmless — these are
 * identifiers, not counts — so never assert that IDs are gap-free.
 */
class Ids
{
    // Makes one ID, e.g. make('order_id_seq', 'ORD', 5) gives ORD00042.
    public static function make(string $sequence, string $prefix, int $pad): string
    {
        return self::makeMany($sequence, $prefix, $pad, 1)[0];
    }

    /** Pull N IDs in one query instead of N round trips. */
    public static function makeMany(string $sequence, string $prefix, int $pad, int $count): array
    {
        $rows = DB::select('SELECT nextval(?) AS n FROM generate_series(1, ?)', [$sequence, $count]);

        return array_map(
            fn ($row) => $prefix.str_pad((string) $row->n, $pad, '0', STR_PAD_LEFT),
            $rows
        );
    }
}
