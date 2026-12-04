<?php

namespace Database\Factories;

use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = rtrim(fake()->sentence(fake()->numberBetween(2, 4)), '.');
        $sku = Str::upper(fake()->unique()->bothify('???-#####'));

        return [
            'name' => $name,
            'sku' => $sku,
            'slug' => Str::slug("{$name} {$sku}"),
            'short_description' => fake()->sentence(12),
            'description' => fake()->paragraphs(3, true),
            'images' => [],
            'is_promotion' => fake()->boolean(20),
            'is_featured' => fake()->boolean(20),
            'is_in_slider' => fake()->boolean(10),
        ];
    }
}
