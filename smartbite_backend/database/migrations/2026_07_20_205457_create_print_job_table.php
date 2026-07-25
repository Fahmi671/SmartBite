<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Backs the kitchen-printer queue: a Waiter action (new order, add-on,
 * correction, manual reprint) creates one row here; the Kitchen Staff
 * device that's Bluetooth-paired to the physical printer polls for
 * unprinted rows, prints them, and marks them done. See PrintJobController.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('PrintJob', function (Blueprint $table) {
            $table->string('Print_ID', 10)->primary();
            $table->string('Order_ID', 10);
            $table->string('JobType', 20);
            $table->string('Title', 100);
            $table->string('Subtitle', 100)->nullable();
            $table->text('ItemsJson');
            $table->boolean('Printed')->default(false);
            $table->timestamp('CreatedAt')->useCurrent();
            $table->timestamp('PrintedAt')->nullable();

            $table->foreign('Order_ID')->references('Order_ID')->on('Order');
        });

        // New table, starts empty — the sequence can just start at 1
        // directly, unlike the other ID sequences which had to compute
        // past whatever rows already existed.
        DB::statement('CREATE SEQUENCE IF NOT EXISTS print_job_id_seq START WITH 1');
    }

    public function down(): void
    {
        Schema::dropIfExists('PrintJob');
        DB::statement('DROP SEQUENCE IF EXISTS print_job_id_seq');
    }
};
