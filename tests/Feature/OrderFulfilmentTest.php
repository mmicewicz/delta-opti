<?php

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Place;
use App\Models\ProductStock;
use App\Models\User;

/**
 * Create a paid order for 3 units of a product kept in two places: 2 units
 * in the first and 5 in the second.
 *
 * @return array{0: OrderItem, 1: ProductStock, 2: ProductStock}
 */
function orderAwaitingFulfilment(): array
{
    $item = OrderItem::factory()->for(Order::factory()->status(OrderStatus::Paid))->create(['quantity' => 3]);
    $first = ProductStock::factory()->create(['product_id' => $item->product_id, 'place_id' => Place::factory(), 'quantity' => 2]);
    $second = ProductStock::factory()->create(['product_id' => $item->product_id, 'place_id' => Place::factory(), 'quantity' => 5]);

    return [$item, $first, $second];
}

test('the fulfilment lists the ordered products with the units every place holds', function () {
    $user = User::factory()->create();
    [$item, $first, $second] = orderAwaitingFulfilment();
    $emptyPlace = Place::factory()->create();

    $response = $this->actingAs($user)->getJson(route('admin.orders.fulfilment.show', $item->order_id));

    $response
        ->assertOk()
        ->assertJsonPath('awaitsFulfilment', true)
        ->assertJsonPath('items.0.id', $item->id)
        ->assertJsonPath('items.0.quantity', 3)
        ->assertJsonCount(3, 'items.0.stocks');
    expect(collect($response->json('items.0.stocks'))->pluck('quantity', 'placeId')->all())
        ->toEqual([$first->place_id => 2, $second->place_id => 5, $emptyPlace->id => 0]);
});

test('fulfilling an order sends the units from the chosen places and takes them out of their stock', function () {
    $user = User::factory()->create();
    [$item, $first, $second] = orderAwaitingFulfilment();

    $response = $this->actingAs($user)->post(route('admin.orders.fulfilment.store', $item->order_id), [
        'shipments' => [
            ['order_item_id' => $item->id, 'place_id' => $first->place_id, 'quantity' => 2],
            ['order_item_id' => $item->id, 'place_id' => $second->place_id, 'quantity' => 1],
        ],
    ]);

    $response->assertRedirect()->assertSessionHasNoErrors();
    expect($first->refresh()->quantity)->toBe(0)
        ->and($second->refresh()->quantity)->toBe(4)
        ->and($item->shipments()->count())->toBe(2);
    $order = $item->order->refresh();
    expect($order->status)->toBe(OrderStatus::Fulfilled)
        ->and($order->fulfilled_at)->not->toBeNull();
});

test('an order must be sent in full, no more and no fewer units than ordered', function (int $quantity) {
    $user = User::factory()->create();
    [$item, , $second] = orderAwaitingFulfilment();

    $response = $this->actingAs($user)->post(route('admin.orders.fulfilment.store', $item->order_id), [
        'shipments' => [['order_item_id' => $item->id, 'place_id' => $second->place_id, 'quantity' => $quantity]],
    ]);

    $response->assertSessionHasErrors('shipments');
    expect($second->refresh()->quantity)->toBe(5)
        ->and($item->order->refresh()->status)->toBe(OrderStatus::Paid);
})->with([2, 4]);

test('a place cannot send more units than it holds', function () {
    $user = User::factory()->create();
    [$item, $first, $second] = orderAwaitingFulfilment();

    $response = $this->actingAs($user)->post(route('admin.orders.fulfilment.store', $item->order_id), [
        'shipments' => [['order_item_id' => $item->id, 'place_id' => $first->place_id, 'quantity' => 3]],
    ]);

    $response->assertSessionHasErrors('shipments');
    expect($first->refresh()->quantity)->toBe(2)
        ->and($second->refresh()->quantity)->toBe(5)
        ->and($item->shipments()->count())->toBe(0);
});

test('an order cannot ship items of another order', function () {
    $user = User::factory()->create();
    [$item, , $second] = orderAwaitingFulfilment();
    $otherItem = OrderItem::factory()->create(['product_id' => $item->product_id]);

    $response = $this->actingAs($user)->post(route('admin.orders.fulfilment.store', $item->order_id), [
        'shipments' => [
            ['order_item_id' => $item->id, 'place_id' => $second->place_id, 'quantity' => 3],
            ['order_item_id' => $otherItem->id, 'place_id' => $second->place_id, 'quantity' => 1],
        ],
    ]);

    $response->assertSessionHasErrors('shipments.1.order_item_id');
    expect($second->refresh()->quantity)->toBe(5);
});

test('an order is fulfilled only once', function () {
    $user = User::factory()->create();
    [$item, , $second] = orderAwaitingFulfilment();
    $item->order->update(['status' => OrderStatus::Fulfilled, 'fulfilled_at' => now()]);

    $response = $this->actingAs($user)->post(route('admin.orders.fulfilment.store', $item->order_id), [
        'shipments' => [['order_item_id' => $item->id, 'place_id' => $second->place_id, 'quantity' => 3]],
    ]);

    $response->assertSessionHasErrors('shipments');
    expect($second->refresh()->quantity)->toBe(5);
});

test('guests cannot fulfil orders', function () {
    [$item, , $second] = orderAwaitingFulfilment();

    $this->getJson(route('admin.orders.fulfilment.show', $item->order_id))->assertUnauthorized();
    $this->post(route('admin.orders.fulfilment.store', $item->order_id), [
        'shipments' => [['order_item_id' => $item->id, 'place_id' => $second->place_id, 'quantity' => 3]],
    ])->assertRedirect(route('login'));

    expect($second->refresh()->quantity)->toBe(5);
});
