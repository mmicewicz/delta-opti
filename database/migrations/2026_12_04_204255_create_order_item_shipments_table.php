<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * How many units of an ordered product were sent from a place when the
     * order was fulfilled. An item can be split between places. The place
     * name is copied, so the shipment still reads correctly after the place
     * is renamed or removed.
     */
    public function up(): void
    {
        Schema::create('order_item_shipments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_item_id')->constrained()->cascadeOnDelete();
            $table->foreignId('place_id')->nullable()->constrained()->nullOnDelete();
            $table->string('place_name');
            $table->unsignedInteger('quantity');
            $table->timestamps();

            $table->unique(['order_item_id', 'place_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('order_item_shipments');
    }
};
