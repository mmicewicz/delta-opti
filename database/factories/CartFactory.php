<?php

namespace Database\Factories;

use App\Models\Cart;
use App\Models\Currency;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Cart>
 */
class CartFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'session_id' => Str::random(40),
            'currency_id' => Currency::factory(),
        ];
    }

    /**
     * Indicate that the cart was paid, so an order was made from it.
     */
    public function paid(): static
    {
        return $this->state(fn (array $attributes) => [
            'paid_at' => now(),
        ]);
    }

    /**
     * Indicate that the cart was last changed before the reservation time,
     * so it no longer reserves its products.
     */
    public function expired(): static
    {
        return $this->state(fn (array $attributes) => [
            'updated_at' => now()->subMinutes(config()->integer('shop.cart_reservation_minutes') + 1),
        ]);
    }
}
