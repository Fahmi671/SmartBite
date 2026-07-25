<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * DemandPredictionController generates 20 rows (one per ingredient) in a
 * tight loop per request. Its old "SELECT MAX(Prediction_ID)+1" pattern
 * collides under real concurrency (two Apply clicks, two tabs) — a
 * Postgres sequence is the atomic, race-free way to hand out the next
 * number, no matter how many requests overlap.
 */
return new class extends Migration
{
    public function up(): void
    {
        $maxId = DB::table('DemandPrediction')->orderByDesc('Prediction_ID')->value('Prediction_ID');
        $start = $maxId ? ((int) substr($maxId, 3)) + 1 : 1;

        DB::statement("CREATE SEQUENCE IF NOT EXISTS demand_prediction_id_seq START WITH {$start}");
    }

    public function down(): void
    {
        DB::statement('DROP SEQUENCE IF EXISTS demand_prediction_id_seq');
    }
};
