<?php

use App\Actions\Orders\FulfilOrderAutomatically;
use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Place;
use App\Models\Product;
use App\Models\ProductStock;
use Illuminate\Support\Facades\DB;

/**
 * Create places holding a product, one per entry: whether the place is
 * the default one and the units it holds.
 *
 * @param  list<array{0: bool, 1: int}>  $places
 * @return list<ProductStock>
 */
function stocksInPlaces(Product $product, array $places): array
{
    return array_map(fn (array $place): ProductStock => ProductStock::factory()->create([
        'product_id' => $product->id,
        'place_id' => $place[0] ? Place::factory()->default() : Place::factory(),
        'quantity' => $place[1],
    ]), $places);
}

/**
 * Get the units sent of an order item from each of the given stocks' places,
 * in the stocks' order.
 *
 * @param  list<ProductStock>  $stocks
 * @return list<int>
 */
function unitsSentFrom(OrderItem $item, array $stocks): array
{
    $sent = $item->shipments()->pluck('quantity', 'place_id');

    return array_map(fn (ProductStock $stock): int => (int) $sent->get($stock->place_id, 0), $stocks);
}

test('the order is sent from the places chosen automatically', function (array $places, int $ordered, array $expected) {
    $item = OrderItem::factory()->for(Order::factory()->status(OrderStatus::Paid))->create(['quantity' => $ordered]);
    $stocks = stocksInPlaces($item->product, $places);

    $fulfilled = DB::transaction(fn (): bool => app(FulfilOrderAutomatically::class)->handle($item->order));

    expect($fulfilled)->toBeTrue()
        ->and(unitsSentFrom($item, $stocks))->toBe($expected)
        ->and($item->order->refresh()->status)->toBe(OrderStatus::Fulfilled)
        ->and(array_map(fn (ProductStock $stock): int => $stock->refresh()->quantity, $stocks))
        ->toBe(array_map(fn (array $place, int $sent): int => $place[1] - $sent, $places, $expected));
})->with([
    'all from the default place when it holds enough, even if another holds more' => [[[true, 5], [false, 20]], 4, [4, 0]],
    'the default place emptied first, the rest from another place' => [[[true, 2], [false, 20]], 5, [2, 3]],
    'all from another place when the default one holds none' => [[[true, 0], [false, 20]], 5, [0, 5]],
    'the rest from the place holding the most when there are more places' => [[[true, 2], [false, 4], [false, 9]], 6, [2, 0, 4]],
    'all from the place holding the most without a default place' => [[[false, 4], [false, 9]], 3, [0, 3]],
    'the place holding the most emptied first without a default place' => [[[false, 4], [false, 9]], 11, [2, 9]],
    'the biggest places emptied in turn without a default place' => [[[false, 3], [false, 5], [false, 4]], 10, [1, 5, 4]],
]);

test('the order is left for a worker when the places together hold too few units', function () {
    $item = OrderItem::factory()->for(Order::factory()->status(OrderStatus::Paid))->create(['quantity' => 8]);
    $stocks = stocksInPlaces($item->product, [[true, 3], [false, 4]]);

    $fulfilled = DB::transaction(fn (): bool => app(FulfilOrderAutomatically::class)->handle($item->order));

    expect($fulfilled)->toBeFalse()
        ->and($item->shipments()->count())->toBe(0)
        ->and($item->order->refresh()->status)->toBe(OrderStatus::Paid)
        ->and($stocks[0]->refresh()->quantity)->toBe(3)
        ->and($stocks[1]->refresh()->quantity)->toBe(4);
});

test('every product of the order is split between the places on its own', function () {
    $order = Order::factory()->status(OrderStatus::Paid)->create();
    $first = OrderItem::factory()->for($order)->create(['quantity' => 3]);
    $second = OrderItem::factory()->for($order)->create(['quantity' => 3]);
    $default = Place::factory()->default()->create();
    $other = Place::factory()->create();
    ProductStock::factory()->create(['product_id' => $first->product_id, 'place_id' => $default->id, 'quantity' => 5]);
    ProductStock::factory()->create(['product_id' => $first->product_id, 'place_id' => $other->id, 'quantity' => 5]);
    ProductStock::factory()->create(['product_id' => $second->product_id, 'place_id' => $default->id, 'quantity' => 1]);
    ProductStock::factory()->create(['product_id' => $second->product_id, 'place_id' => $other->id, 'quantity' => 5]);

    DB::transaction(fn (): bool => app(FulfilOrderAutomatically::class)->handle($order));

    expect($first->shipments()->pluck('quantity', 'place_id')->all())->toEqual([$default->id => 3])
        ->and($second->shipments()->pluck('quantity', 'place_id')->all())->toEqual([$default->id => 1, $other->id => 2]);
});
