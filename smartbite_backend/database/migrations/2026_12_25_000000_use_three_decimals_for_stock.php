<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Stock amounts keep 3 decimals (1 gram). Money stays at 2.
return new class extends Migration
{
    public function up(): void
    {
        $this->setDecimals(3);
    }

    // Going back rounds the saved amounts to 2 decimals.
    public function down(): void
    {
        $this->setDecimals(2);
    }

    private function setDecimals(int $decimals): void
    {
        DB::statement("ALTER TABLE \"StockHistoryLog\" ALTER COLUMN \"Quantity\" TYPE numeric(10,$decimals)");
        DB::statement("ALTER TABLE \"WasteLog\" ALTER COLUMN \"QuantityWaste\" TYPE numeric(10,$decimals)");
        DB::statement("ALTER TABLE \"Ingredient\" ALTER COLUMN \"MinimumTrigger\" TYPE numeric(10,$decimals)");
        DB::statement("ALTER TABLE \"DemandPrediction\" ALTER COLUMN \"PredictedQuantity\" TYPE numeric(10,$decimals), ALTER COLUMN \"RecommendedPurchaseAmount\" TYPE numeric(10,$decimals)");
    }
};
