<?php

use App\Enums\OrderStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * An order placed by a buyer who does not log in, so the buyer's data is
     * stored on the order itself. The payment method and the carrier keep
     * their names next to the reference, so the order still reads correctly
     * after either is renamed or removed.
     */
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('status', 32)->default(OrderStatus::Ordered->value)->index();
            $table->string('first_name');
            $table->string('last_name');
            $table->string('email');
            $table->string('phone', 32);
            $table->string('shipping_address');
            $table->string('shipping_city');
            $table->string('shipping_postal_code', 16);
            $table->string('shipping_country');
            $table->string('billing_name');
            $table->string('billing_company')->nullable();
            $table->string('billing_tax_number', 32)->nullable();
            $table->string('billing_address');
            $table->string('billing_city');
            $table->string('billing_postal_code', 16);
            $table->string('billing_country');
            $table->foreignId('payment_method_id')->nullable()->constrained()->nullOnDelete();
            $table->string('payment_method_name');
            $table->foreignId('carrier_id')->nullable()->constrained()->nullOnDelete();
            $table->string('carrier_name');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
