<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('OrderItem', function (Blueprint $table) {
            $table->string('Remark', 255)->nullable();
        });

        Schema::create('PaymentItem', function (Blueprint $table) {
            $table->string('Payment_ID', 15);
            $table->string('OrderItem_ID', 15);
            $table->unsignedInteger('QuantityPaid');
            $table->primary(['Payment_ID', 'OrderItem_ID']);
            $table->foreign('Payment_ID')->references('Payment_ID')->on('Payment')->cascadeOnDelete();
            $table->foreign('OrderItem_ID')->references('OrderItem_ID')->on('OrderItem');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('PaymentItem');
        Schema::table('OrderItem', function (Blueprint $table) {
            $table->dropColumn('Remark');
        });
    }
};
