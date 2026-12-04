<?php

namespace Database\Seeders;

use App\Enums\OrderStatus;
use App\Helpers\OrderNumber;
use App\Models\Carrier;
use App\Models\Currency;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PaymentMethod;
use App\Models\ProductPrice;
use DateTime;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class OrderSeeder extends Seeder
{
    /**
     * Seed 20 orders from the last 30 days, in random statuses, each with a
     * few products at their current price in the default currency. Stock is
     * not decreased: these are sample data, not placed orders. Fulfilled and
     * delivered orders get a fulfilment time, so only the waiting ones
     * reserve products. The dates are
     * created in order, so the ids follow them as with real orders. The
     * numbers are given here, as the seeders run without the model events
     * that number orders.
     */
    public function run(): void
    {
        $currency = Currency::query()->where('is_default', true)->first() ?? Currency::factory()->default()->create();
        $paymentMethods = PaymentMethod::all();
        $carriers = Carrier::all();
        $currentPrices = ProductPrice::query()
            ->whereIn('id', ProductPrice::query()
                ->selectRaw('max(id)')
                ->where('currency_id', $currency->id)
                ->groupBy('product_id'))
            ->get();

        if ($currentPrices->isEmpty()) {
            return;
        }

        $dates = collect(range(1, 20))
            ->map(fn (): DateTime => fake()->dateTimeBetween('-30 days'))
            ->sort();

        foreach ($dates as $createdAt) {
            $paymentMethod = $paymentMethods->isNotEmpty() ? $paymentMethods->random() : PaymentMethod::factory()->create();
            $carrier = $carriers->isNotEmpty() ? $carriers->random() : Carrier::factory()->create();

            $status = fake()->randomElement(OrderStatus::cases());

            $order = Order::factory()
                ->status($status)
                ->when(fake()->boolean(30), fn ($factory) => $factory->forCompany())
                ->create([
                    'paid_at' => $status === OrderStatus::Ordered ? null : $createdAt,
                    'fulfilled_at' => in_array($status, [OrderStatus::Fulfilled, OrderStatus::Delivered], true) ? $createdAt : null,
                    'currency_id' => $currency->id,
                    'currency_code' => $currency->code,
                    'payment_method_id' => $paymentMethod->id,
                    'payment_method_name' => $paymentMethod->name,
                    'carrier_id' => $carrier->id,
                    'carrier_name' => $carrier->name,
                    'number' => OrderNumber::forOrder(Carbon::instance($createdAt)),
                    'created_at' => $createdAt,
                    'updated_at' => $createdAt,
                ]);

            foreach ($currentPrices->random(min(fake()->numberBetween(1, 4), $currentPrices->count())) as $price) {
                OrderItem::factory()->create([
                    'order_id' => $order->id,
                    'product_price_id' => $price->id,
                    'created_at' => $createdAt,
                    'updated_at' => $createdAt,
                ]);
            }
        }
    }
}
