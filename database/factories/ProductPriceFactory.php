<?php

namespace Database\Factories;

use App\Models\Currency;
use App\Models\Product;
use App\Models\ProductPrice;
use App\Models\Tax;
use App\Services\PricingService;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProductPrice>
 */
class ProductPriceFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $net = fake()->numberBetween(100, 100000);

        return [
            'product_id' => Product::factory(),
            'currency_id' => Currency::factory(),
            'tax_id' => Tax::factory(),
            'tax_rate' => fn (array $attributes): int => (int) Tax::query()->whereKey($attributes['tax_id'])->value('rate'),
            'net' => $net,
            'gross' => fn (array $attributes): int => app(PricingService::class)->grossFromNet($attributes['net'], $attributes['tax_rate']),
        ];
    }
}
