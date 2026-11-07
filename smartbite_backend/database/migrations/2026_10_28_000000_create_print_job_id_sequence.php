<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * PrintJobController generated PRN ids with "SELECT MAX(id)+1", which hands two
 * concurrent waiters the same number and crashes one of them with a duplicate
 * key. Postgres sequences are atomic.
 */
return new class extends Migration
{
    public function up(): void
    {
        $maxId = DB::table('PrintJob')->orderByDesc('Print_ID')->value('Print_ID');
        $start = $maxId ? ((int) substr($maxId, 3)) + 1 : 1;

        DB::statement("CREATE SEQUENCE IF NOT EXISTS print_job_id_seq START WITH {$start}");
    }

    public function down(): void
    {
        DB::statement('DROP SEQUENCE IF EXISTS print_job_id_seq');
    }
};
