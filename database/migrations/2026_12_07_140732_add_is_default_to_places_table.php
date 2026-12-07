<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * At most one place is the default one: orders take their units from it
     * first. Without a default place they come from the places holding
     * the most units.
     */
    public function up(): void
    {
        Schema::table('places', function (Blueprint $table) {
            $table->boolean('is_default')->default(false)->after('email');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('places', function (Blueprint $table) {
            $table->dropColumn('is_default');
        });
    }
};
