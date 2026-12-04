<?php

namespace Database\Factories;

use App\Models\OrderItem;
use App\Models\OrderItemShipment;
use App\Models\Place;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<OrderItemShipment>
 */
class OrderItemShipmentFactory extends Factory
{
    /**
     * Define the model's default state: the whole item sent from one place.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'order_item_id' => OrderItem::factory(),
            'place_id' => Place::factory(),
            'place_name' => fn (array $attributes): string => (string) Place::query()->whereKey($attributes['place_id'])->value('name'),
            'quantity' => fn (array $attributes): int => (int) OrderItem::query()->whereKey($attributes['order_item_id'])->value('quantity'),
        ];
    }
}
