<?php

use App\Enums\OrderStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * When the order was paid: the time its cart was paid, as the order is
     * made right after. Existing orders past the "ordered" status, other
     * than cancelled ones, count as paid when they were placed.
     */
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->timestamp('paid_at')->nullable()->after('carrier_name');
        });

        DB::table('orders')
            ->whereNotIn('status', [OrderStatus::Ordered->value, OrderStatus::Cancelled->value])
            ->update(['paid_at' => DB::raw('created_at')]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn('paid_at');
        });
    }
};
