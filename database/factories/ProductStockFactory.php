<?php

namespace Database\Factories;

use App\Models\Place;
use App\Models\Product;
use App\Models\ProductStock;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProductStock>
 */
class ProductStockFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'product_id' => Product::factory(),
            'place_id' => Place::factory(),
            'quantity' => fake()->numberBetween(0, 100),
        ];
    }
}
