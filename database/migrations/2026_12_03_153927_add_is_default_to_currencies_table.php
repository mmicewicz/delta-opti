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
     * Exactly one currency is the default one; the oldest existing
     * currency takes that role so the rule holds from the start.
     */
    public function up(): void
    {
        Schema::table('currencies', function (Blueprint $table) {
            $table->boolean('is_default')->default(false)->after('is_active');
        });

        $firstCurrencyId = DB::table('currencies')->orderBy('id')->value('id');

        if ($firstCurrencyId !== null) {
            DB::table('currencies')->where('id', $firstCurrencyId)->update(['is_default' => true, 'is_active' => true]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('currencies', function (Blueprint $table) {
            $table->dropColumn('is_default');
        });
    }
};
