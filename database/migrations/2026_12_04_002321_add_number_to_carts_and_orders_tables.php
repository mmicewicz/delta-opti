<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * The number shown to the buyer and the shop: CART/2026/12/0007 for a
     * cart and ORD/2026/12/0007 for the order placed from it. The sequence
     * within the month is shared by carts and orders, so the order keeps its
     * cart's sequence. Existing carts and orders are numbered together, in
     * the order they were created.
     */
    public function up(): void
    {
        foreach (['carts', 'orders'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->string('number', 32)->nullable()->unique()->after('id');
            });
        }

        $records = DB::table('carts')->select(['id', 'created_at'])->selectRaw("'carts' as table_name")
            ->unionAll(DB::table('orders')->select(['id', 'created_at'])->selectRaw("'orders' as table_name"))
            ->orderBy('created_at')
            ->orderBy('id')
            ->get();

        $lastNumbers = [];

        foreach ($records as $record) {
            $month = Carbon::parse($record->created_at ?? 'now')->format('Y/m/');
            $lastNumbers[$month] = ($lastNumbers[$month] ?? 0) + 1;
            $prefix = $record->table_name === 'carts' ? 'CART/' : 'ORD/';

            DB::table($record->table_name)->where('id', $record->id)->update([
                'number' => $prefix.$month.str_pad((string) $lastNumbers[$month], 4, '0', STR_PAD_LEFT),
            ]);
        }

        foreach (['carts', 'orders'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->string('number', 32)->nullable(false)->change();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        foreach (['carts', 'orders'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->dropUnique(['number']);
                $table->dropColumn('number');
            });
        }
    }
};
