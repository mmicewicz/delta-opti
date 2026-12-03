<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Prices are an append-only history: a new price is a new row and the
     * latest row per product and currency is the current price. A product
     * has one price everywhere; only its stock differs between places.
     * Net and gross are whole numbers in the currency's minor unit
     * (grosze for PLN, 100 = 1 zł), calculated by the application and
     * stored as they are; the VAT rate is copied so the history survives
     * later changes to the tax.
     */
    public function up(): void
    {
        Schema::create('product_prices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('currency_id')->constrained()->cascadeOnDelete();
            $table->foreignId('tax_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedTinyInteger('tax_rate');
            $table->unsignedBigInteger('net');
            $table->unsignedBigInteger('gross');
            $table->timestamps();

            $table->index(['product_id', 'currency_id', 'id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('product_prices');
    }
};
