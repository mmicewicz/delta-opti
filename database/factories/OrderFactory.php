<?php

namespace Database\Factories;

use App\Enums\OrderStatus;
use App\Models\Carrier;
use App\Models\Currency;
use App\Models\Order;
use App\Models\PaymentMethod;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Order>
 */
class OrderFactory extends Factory
{
    /**
     * Define the model's default state: a private buyer who gets the
     * invoice at the shipping address.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $firstName = fake()->firstName();
        $lastName = fake()->lastName();
        $address = fake()->streetAddress();
        $city = fake()->city();
        $postalCode = fake()->numerify('##-###');

        return [
            'status' => OrderStatus::Ordered,
            'currency_id' => Currency::factory(),
            'currency_code' => fn (array $attributes): string => (string) Currency::query()->whereKey($attributes['currency_id'])->value('code'),
            'first_name' => $firstName,
            'last_name' => $lastName,
            'email' => fake()->safeEmail(),
            'phone' => fake()->numerify('+48 ### ### ###'),
            'shipping_address' => $address,
            'shipping_city' => $city,
            'shipping_postal_code' => $postalCode,
            'shipping_country' => 'Polska',
            'billing_name' => "{$firstName} {$lastName}",
            'billing_company' => null,
            'billing_tax_number' => null,
            'billing_address' => $address,
            'billing_city' => $city,
            'billing_postal_code' => $postalCode,
            'billing_country' => 'Polska',
            'payment_method_id' => PaymentMethod::factory(),
            'payment_method_name' => fn (array $attributes): string => (string) PaymentMethod::query()->whereKey($attributes['payment_method_id'])->value('name'),
            'carrier_id' => Carrier::factory(),
            'carrier_name' => fn (array $attributes): string => (string) Carrier::query()->whereKey($attributes['carrier_id'])->value('name'),
        ];
    }

    /**
     * Indicate that the order is in the given status.
     */
    public function status(OrderStatus $status): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => $status,
        ]);
    }

    /**
     * Indicate that a worker fulfilled the order, so it no longer reserves
     * its products.
     */
    public function fulfilled(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => OrderStatus::Fulfilled,
            'fulfilled_at' => now(),
        ]);
    }

    /**
     * Indicate that the invoice is issued to a company.
     */
    public function forCompany(): static
    {
        return $this->state(fn (array $attributes) => [
            'billing_company' => fake()->company(),
            'billing_tax_number' => fake()->numerify('##########'),
        ]);
    }
}
