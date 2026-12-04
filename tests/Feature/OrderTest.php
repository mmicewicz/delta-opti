<?php

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\ProductPrice;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('the orders index page lists orders with their total and the statuses to choose from', function () {
    $user = User::factory()->create();
    $order = Order::factory()->status(OrderStatus::Paid)->create();
    $price = ProductPrice::factory()->create(['currency_id' => $order->currency_id, 'net' => 1000, 'gross' => 1230, 'tax_rate' => 23]);
    OrderItem::factory()->for($order)->create(['product_price_id' => $price->id, 'quantity' => 3]);

    $response = $this
        ->actingAs($user)
        ->get(route('admin.orders.index'));

    $response->assertInertia(fn (Assert $page) => $page
        ->component('admin/orders/Index')
        ->where('orders.data.0.id', $order->id)
        ->where('orders.data.0.status', OrderStatus::Paid->value)
        ->where('orders.data.0.currencyCode', $order->currency_code)
        ->where('orders.data.0.totalGross', 3690)
        ->missing('orders.data.0.items')
        ->has('statuses', count(OrderStatus::cases()))
    );
});

test('guests cannot access orders', function () {
    $response = $this->get(route('admin.orders.index'));

    $response->assertRedirect(route('login'));
});

test('orders can be searched by order number, buyer name or email', function (string $search) {
    $user = User::factory()->create();
    $order = Order::factory()->create(['number' => 'ORD/2026/12/0007', 'first_name' => 'Anna', 'last_name' => 'Kowalska', 'email' => 'anna@example.com']);
    Order::factory()->create(['number' => 'ORD/2026/12/0008', 'first_name' => 'Jan', 'last_name' => 'Nowak', 'email' => 'jan@example.com']);

    $response = $this
        ->actingAs($user)
        ->get(route('admin.orders.index', ['search' => $search]));

    $response->assertInertia(fn (Assert $page) => $page
        ->has('orders.data', 1)
        ->where('orders.data.0.id', $order->id)
    );
})->with([
    'by order number' => ['2026/12/0007'],
    'by last name' => ['Kowal'],
    'by email' => ['anna@'],
]);

test('the order details keep the products, prices and totals it was placed with after the product changes or is deleted', function () {
    $user = User::factory()->create();
    $order = Order::factory()->forCompany()->create();
    $price = ProductPrice::factory()->create(['currency_id' => $order->currency_id, 'net' => 1000, 'gross' => 1230, 'tax_rate' => 23]);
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
        ->getJson(route('admin.orders.show', $order));

    $response
        ->assertOk()
        ->assertJsonPath('currencyCode', $order->currency_code)
        ->assertJsonPath('billingCompany', $order->billing_company)
        ->assertJsonPath('items.0.productId', null)
        ->assertJsonPath('items.0.productName', $productName)
        ->assertJsonPath('items.0.net', 1000)
        ->assertJsonPath('items.0.gross', 1230)
        ->assertJsonPath('totalNet', 3000)
        ->assertJsonPath('totalGross', 3690);
});

test('guests cannot read order details', function () {
    $order = Order::factory()->create();

    $response = $this->getJson(route('admin.orders.show', $order));

    $response->assertUnauthorized();
});

test('the status of an order can be changed by hand', function () {
    $user = User::factory()->create();
    $order = Order::factory()->create();

    $response = $this
        ->actingAs($user)
        ->patch(route('admin.orders.status.update', $order), ['status' => OrderStatus::Delivered->value]);

    $response->assertRedirect();
    expect($order->refresh()->status)->toBe(OrderStatus::Delivered);
});

test('the status of an order must be one of the available statuses', function () {
    $user = User::factory()->create();
    $order = Order::factory()->create();

    $response = $this
        ->actingAs($user)
        ->patch(route('admin.orders.status.update', $order), ['status' => 'shipped']);

    $response->assertSessionHasErrors('status');
    expect($order->refresh()->status)->toBe(OrderStatus::Ordered);
});

test('orders can be deleted with their items', function () {
    $user = User::factory()->create();
    $item = OrderItem::factory()->create();

    $response = $this
        ->actingAs($user)
        ->delete(route('admin.orders.destroy', $item->order_id));

    $response->assertRedirect();
    $this->assertDatabaseMissing('orders', ['id' => $item->order_id]);
    $this->assertDatabaseMissing('order_items', ['id' => $item->id]);
});
