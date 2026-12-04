<?php

namespace Database\Factories;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\ProductPrice;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<OrderItem>
 */
class OrderItemFactory extends Factory
{
    /**
     * Define the model's default state: the product and its price are
     * copied from the referenced price, as when the order is placed. The
     * default price is in the order's currency.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'order_id' => Order::factory(),
            'product_price_id' => fn (array $attributes): int => ProductPrice::factory()->create([
                'currency_id' => Order::query()->whereKey($attributes['order_id'])->value('currency_id'),
            ])->id,
            'product_id' => fn (array $attributes): int => $this->price($attributes)->product_id,
            'product_name' => fn (array $attributes): string => $this->price($attributes)->product->name,
            'product_sku' => fn (array $attributes): string => $this->price($attributes)->product->sku,
            'tax_rate' => fn (array $attributes): int => $this->price($attributes)->tax_rate,
            'net' => fn (array $attributes): int => $this->price($attributes)->net,
            'gross' => fn (array $attributes): int => $this->price($attributes)->gross,
            'quantity' => fake()->numberBetween(1, 5),
        ];
    }

    /**
     * Get the price the item is ordered at.
     *
     * @param  array<string, mixed>  $attributes
     */
    private function price(array $attributes): ProductPrice
    {
        return ProductPrice::query()->with('product')->whereKey($attributes['product_price_id'])->firstOrFail();
    }
}
