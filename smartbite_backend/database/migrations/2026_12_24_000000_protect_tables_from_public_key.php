<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    // The other tables already have this protection.
    private const TABLES = ['PaymentItem', 'PrintJob', 'personal_access_tokens', 'cache', 'cache_locks', 'migrations'];

    // Row security with no rules: the Supabase public key can no longer read or change these tables.
    // This backend is not affected, because it connects as the owner of the tables.
    public function up(): void
    {
        foreach (self::TABLES as $table) {
            DB::statement("ALTER TABLE \"$table\" ENABLE ROW LEVEL SECURITY");
        }
    }

    public function down(): void
    {
        foreach (self::TABLES as $table) {
            DB::statement("ALTER TABLE \"$table\" DISABLE ROW LEVEL SECURITY");
        }
    }
};
