<?php

use App\Helpers\OrderNumber;
use App\Models\Cart;
use App\Models\Order;

test('carts and orders share one sequence within the month they are created in', function () {
    $this->travelTo('2026-12-04 10:00');
    $cart = Cart::factory()->create();
    $order = Order::factory()->create();
    $nextCart = Cart::factory()->create();
    $this->travelTo('2027-01-02 10:00');
    $nextMonthOrder = Order::factory()->create();

    expect($cart->number)->toBe('CART/2026/12/0001')
        ->and($order->number)->toBe('ORD/2026/12/0002')
        ->and($nextCart->number)->toBe('CART/2026/12/0003')
        ->and($nextMonthOrder->number)->toBe('ORD/2027/01/0001');
});

test('the order placed from a cart keeps the cart number with the order prefix', function () {
    $cart = Cart::factory()->create(['number' => 'CART/2026/12/0007']);

    $order = Order::factory()->create(['number' => OrderNumber::forOrderFromCart($cart)]);

    expect($order->number)->toBe('ORD/2026/12/0007');
});

test('numbers keep counting past four digits', function () {
    $this->travelTo('2026-12-04 10:00');
    Order::factory()->create(['number' => 'ORD/2026/12/9999']);
    Cart::factory()->create(['number' => 'CART/2026/12/10000']);

    $order = Order::factory()->create();

    expect($order->number)->toBe('ORD/2026/12/10001');
});
