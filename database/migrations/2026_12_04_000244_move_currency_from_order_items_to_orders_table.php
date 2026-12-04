<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * An order is placed in one currency, so the currency belongs to the
     * order, not to each of its items. Existing orders take it from their
     * first item; orders without items take the default currency.
     */
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->foreignId('currency_id')->nullable()->after('status')->constrained()->nullOnDelete();
            $table->char('currency_code', 3)->nullable()->after('currency_id');
        });

        DB::table('orders')->update([
            'currency_id' => DB::raw('(select order_items.currency_id from order_items where order_items.order_id = orders.id order by order_items.id limit 1)'),
            'currency_code' => DB::raw('(select order_items.currency_code from order_items where order_items.order_id = orders.id order by order_items.id limit 1)'),
        ]);

        $defaultCurrency = DB::table('currencies')->where('is_default', true)->first(['id', 'code']);

        DB::table('orders')->whereNull('currency_code')->update([
            'currency_id' => $defaultCurrency?->id,
            'currency_code' => $defaultCurrency->code ?? 'PLN',
        ]);

        Schema::table('orders', function (Blueprint $table) {
            $table->char('currency_code', 3)->nullable(false)->change();
        });

        Schema::table('order_items', function (Blueprint $table) {
            $table->dropConstrainedForeignId('currency_id');
            $table->dropColumn('currency_code');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            $table->foreignId('currency_id')->nullable()->after('product_price_id')->constrained()->nullOnDelete();
            $table->char('currency_code', 3)->nullable()->after('currency_id');
        });

        DB::table('order_items')->update([
            'currency_id' => DB::raw('(select orders.currency_id from orders where orders.id = order_items.order_id)'),
            'currency_code' => DB::raw('(select orders.currency_code from orders where orders.id = order_items.order_id)'),
        ]);

        Schema::table('order_items', function (Blueprint $table) {
            $table->char('currency_code', 3)->nullable(false)->change();
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('currency_id');
            $table->dropColumn('currency_code');
        });
    }
};
