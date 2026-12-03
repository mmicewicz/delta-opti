<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * A product as it was ordered. The name, SKU, VAT rate, amounts and
     * currency code are copied at the time of the order, so later changes to
     * the product, its prices or the currency do not change the order. The
     * references to the product, the price and the currency are kept only
     * for tracing and become null when those are deleted. Amounts are per
     * unit, in the currency's minor unit.
     */
    public function up(): void
    {
        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('product_price_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('currency_id')->nullable()->constrained()->nullOnDelete();
            $table->char('currency_code', 3);
            $table->string('product_name');
            $table->string('product_sku', 64);
            $table->unsignedTinyInteger('tax_rate');
            $table->unsignedBigInteger('net');
            $table->unsignedBigInteger('gross');
            $table->unsignedInteger('quantity');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('order_items');
    }
};
