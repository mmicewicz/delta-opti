<?php

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\ProductPrice;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('the orders index page can be rendered', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->get(route('admin.orders.index'));

    $response->assertInertia(fn (Assert $page) => $page->component('admin/orders/Index'));
});

test('guests cannot access orders', function () {
    $response = $this->get(route('admin.orders.index'));

    $response->assertRedirect(route('login'));
});

test('orders can be searched by buyer name or email', function (string $search) {
    $user = User::factory()->create();
    $order = Order::factory()->create(['first_name' => 'Anna', 'last_name' => 'Kowalska', 'email' => 'anna@example.com']);
    Order::factory()->create(['first_name' => 'Jan', 'last_name' => 'Nowak', 'email' => 'jan@example.com']);

    $response = $this
        ->actingAs($user)
        ->get(route('admin.orders.index', ['search' => $search]));

    $response->assertInertia(fn (Assert $page) => $page
        ->has('orders.data', 1)
        ->where('orders.data.0.id', $order->id)
    );
})->with([
    'by last name' => ['Kowal'],
    'by email' => ['anna@'],
]);

test('an order keeps the products, prices and totals it was placed with after the product changes or is deleted', function () {
    $user = User::factory()->create();
    $order = Order::factory()->status(OrderStatus::Paid)->create();
    $price = ProductPrice::factory()->create(['net' => 1000, 'gross' => 1230, 'tax_rate' => 23]);
    $item = OrderItem::factory()->for($order)->create(['product_price_id' => $price->id, 'quantity' => 3]);
    $productName = $item->product_name;
    $price->product->update(['name' => 'Renamed product']);
    ProductPrice::factory()->create([
        'product_id' => $price->product_id,
        'currency_id' => $price->currency_id,
        'tax_id' => $price->tax_id,
        'net' => 5000,
    ]);
    $price->product->delete();

    $response = $this
        ->actingAs($user)
        ->get(route('admin.orders.index'));

    $response->assertInertia(fn (Assert $page) => $page
        ->where('orders.data.0.status', OrderStatus::Paid->value)
        ->where('orders.data.0.items.0.productId', null)
        ->where('orders.data.0.items.0.productName', $productName)
        ->where('orders.data.0.items.0.net', 1000)
        ->where('orders.data.0.items.0.gross', 1230)
        ->where('orders.data.0.currencyCode', $price->currency->code)
        ->where('orders.data.0.totalNet', 3000)
        ->where('orders.data.0.totalGross', 3690)
    );
});
