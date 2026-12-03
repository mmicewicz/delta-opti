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
     * Define the model's default state: the product, its price and its
     * currency are copied from the referenced price, as when the order is
     * placed.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'order_id' => Order::factory(),
            'product_price_id' => ProductPrice::factory(),
            'product_id' => fn (array $attributes): int => $this->price($attributes)->product_id,
            'currency_id' => fn (array $attributes): int => $this->price($attributes)->currency_id,
            'currency_code' => fn (array $attributes): string => $this->price($attributes)->currency->code,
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
        return ProductPrice::query()->with(['product', 'currency'])->findOrFail($attributes['product_price_id']);
    }
}
