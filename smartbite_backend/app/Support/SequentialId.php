<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

// Generates prefixed, zero-padded IDs (CAT001, ORD00042, ...) from a Postgres sequence.
class SequentialId
{
    // $sequence must be a literal sequence name, never user input.
    public static function next(string $sequence, string $prefix, int $padLength = 5): string
    {
        $number = DB::selectOne('SELECT nextval(?) AS n', [$sequence])->n;

        return $prefix.str_pad((string) $number, $padLength, '0', STR_PAD_LEFT);
    }
}
