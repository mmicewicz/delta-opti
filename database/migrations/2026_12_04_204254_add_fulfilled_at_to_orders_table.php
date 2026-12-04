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
     * An order reserves its products until a worker fulfils it, choosing
     * the places they are sent from; only then the stock goes down. The time
     * of the fulfilment marks it. Existing delivered orders count as
     * fulfilled, so they do not reserve stock again.
     */
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->timestamp('fulfilled_at')->nullable()->after('carrier_name');
        });

        DB::table('orders')
            ->where('status', OrderStatus::Delivered->value)
            ->update(['fulfilled_at' => DB::raw('updated_at')]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn('fulfilled_at');
        });
    }
};
