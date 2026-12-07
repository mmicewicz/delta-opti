<?php

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderItemShipment;
use App\Models\ProductPrice;
use App\Models\ProductStock;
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

test('orders can be sorted by a column in either direction', function (string $column, array $lowerAttributes, array $higherAttributes) {
    $user = User::factory()->create();
    $higher = Order::factory()->create($higherAttributes);
    $lower = Order::factory()->create($lowerAttributes);

    $ascending = $this->actingAs($user)->get(route('admin.orders.index', ['sort' => $column, 'direction' => 'asc']));
    $descending = $this->actingAs($user)->get(route('admin.orders.index', ['sort' => $column, 'direction' => 'desc']));

    $ascending->assertInertia(fn (Assert $page) => $page
        ->where('orders.data.0.id', $lower->id)
        ->where('orders.data.1.id', $higher->id)
        ->where('filters.sort', $column)
        ->where('filters.direction', 'asc')
    );
    $descending->assertInertia(fn (Assert $page) => $page
        ->where('orders.data.0.id', $higher->id)
        ->where('orders.data.1.id', $lower->id)
    );
})->with([
    'by number' => ['number', ['number' => 'ORD/2026/12/0001'], ['number' => 'ORD/2026/12/0002']],
    'by date' => ['createdAt', ['created_at' => '2026-12-01 10:00'], ['created_at' => '2026-12-02 10:00']],
    'by customer last name' => ['customer', ['last_name' => 'Adamska'], ['last_name' => 'Zielińska']],
    'by status in the order it is reached' => ['status', ['status' => OrderStatus::Paid], ['status' => OrderStatus::Cancelled]],
    'by paid date' => ['paidAt', ['paid_at' => '2026-12-01 10:00'], ['paid_at' => '2026-12-02 10:00']],
]);

test('orders can be sorted by their total', function () {
    $user = User::factory()->create();
    $smaller = OrderItem::factory()->create(['gross' => 500, 'quantity' => 3]);
    $larger = OrderItem::factory()->create(['gross' => 1000, 'quantity' => 2]);

    $response = $this
        ->actingAs($user)
        ->get(route('admin.orders.index', ['sort' => 'total', 'direction' => 'desc']));

    $response->assertInertia(fn (Assert $page) => $page
        ->where('orders.data.0.id', $larger->order_id)
        ->where('orders.data.1.id', $smaller->order_id)
    );
});

test('orders sorted by an unknown column are listed newest first', function () {
    $user = User::factory()->create();
    $newer = Order::factory()->create(['email' => 'a@example.com', 'created_at' => '2026-12-02 10:00']);
    $older = Order::factory()->create(['email' => 'z@example.com', 'created_at' => '2026-12-01 10:00']);

    $response = $this
        ->actingAs($user)
        ->get(route('admin.orders.index', ['sort' => 'email', 'direction' => 'asc']));

    $response->assertInertia(fn (Assert $page) => $page
        ->where('orders.data.0.id', $newer->id)
        ->where('orders.data.1.id', $older->id)
    );
});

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
    $order = Order::factory()->fulfilled()->create();

    $response = $this
        ->actingAs($user)
        ->patch(route('admin.orders.status.update', $order), ['status' => OrderStatus::Delivered->value]);

    $response->assertRedirect();
    expect($order->refresh()->status)->toBe(OrderStatus::Delivered);
});

test('an order waiting for fulfilment cannot be marked fulfilled or delivered by hand', function (OrderStatus $status) {
    $user = User::factory()->create();
    $order = Order::factory()->status(OrderStatus::Paid)->create();

    $response = $this
        ->actingAs($user)
        ->patch(route('admin.orders.status.update', $order), ['status' => $status->value]);

    $response->assertSessionHasErrors('status');
    expect($order->refresh()->status)->toBe(OrderStatus::Paid);
})->with([OrderStatus::Fulfilled, OrderStatus::Delivered]);

test('a fulfilled order cannot go back to waiting by hand', function () {
    $user = User::factory()->create();
    $order = Order::factory()->fulfilled()->create();

    $response = $this
        ->actingAs($user)
        ->patch(route('admin.orders.status.update', $order), ['status' => OrderStatus::Paid->value]);

    $response->assertSessionHasErrors('status');
    expect($order->refresh()->status)->toBe(OrderStatus::Fulfilled);
});

test('an order set to paid by hand is fulfilled automatically', function () {
    $user = User::factory()->create();
    $item = OrderItem::factory()->for(Order::factory()->status(OrderStatus::Ordered))->create(['quantity' => 3]);
    $stock = ProductStock::factory()->create(['product_id' => $item->product_id, 'quantity' => 5]);

    $response = $this
        ->actingAs($user)
        ->patch(route('admin.orders.status.update', $item->order), ['status' => OrderStatus::Paid->value]);

    $response->assertRedirect()->assertSessionHasNoErrors();
    expect($item->order->refresh()->status)->toBe(OrderStatus::Fulfilled)
        ->and($item->shipments()->sole()->only(['place_id', 'quantity']))->toBe(['place_id' => $stock->place_id, 'quantity' => 3])
        ->and($stock->refresh()->quantity)->toBe(2);
});

test('cancelling a fulfilled order puts the sent units back into the places they were sent from', function () {
    $user = User::factory()->create();
    $item = OrderItem::factory()->for(Order::factory()->fulfilled())->create(['quantity' => 3]);
    $first = ProductStock::factory()->create(['product_id' => $item->product_id, 'quantity' => 2]);
    $second = ProductStock::factory()->create(['product_id' => $item->product_id, 'quantity' => 5]);
    OrderItemShipment::factory()->for($item)->create(['place_id' => $first->place_id, 'quantity' => 2]);
    OrderItemShipment::factory()->for($item)->create(['place_id' => $second->place_id, 'quantity' => 1]);

    $response = $this
        ->actingAs($user)
        ->patch(route('admin.orders.status.update', $item->order), ['status' => OrderStatus::Cancelled->value]);

    $response->assertRedirect()->assertSessionHasNoErrors();
    expect($item->order->refresh()->status)->toBe(OrderStatus::Cancelled)
        ->and($first->refresh()->quantity)->toBe(2)
        ->and($second->refresh()->quantity)->toBe(5);
});

test('a cancelled order cannot get another status, so its units are not given back twice', function (OrderStatus $status) {
    $user = User::factory()->create();
    $order = Order::factory()->fulfilled()->create(['status' => OrderStatus::Cancelled]);

    $response = $this
        ->actingAs($user)
        ->patch(route('admin.orders.status.update', $order), ['status' => $status->value]);

    $response->assertSessionHasErrors('status');
    expect($order->refresh()->status)->toBe(OrderStatus::Cancelled);
})->with([OrderStatus::Fulfilled, OrderStatus::Delivered]);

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

test('the orders listing shows when an order was paid and how many units it holds, and can be sorted by the units', function () {
    $user = User::factory()->create();
    $fewer = OrderItem::factory()->for(Order::factory()->create(['paid_at' => '2026-12-01 10:00']))->create(['quantity' => 2]);
    $more = OrderItem::factory()->create(['quantity' => 5]);
    OrderItem::factory()->for($more->order)->create(['quantity' => 1]);

    $response = $this
        ->actingAs($user)
        ->get(route('admin.orders.index', ['sort' => 'units', 'direction' => 'desc']));

    $response->assertInertia(fn (Assert $page) => $page
        ->where('orders.data.0.id', $more->order_id)
        ->where('orders.data.0.unitsCount', 6)
        ->where('orders.data.1.id', $fewer->order_id)
        ->where('orders.data.1.paidAt', fn (string $paidAt): bool => str_starts_with($paidAt, '2026-12-01T10:00'))
    );
});

test('the panel shares how many orders wait for fulfilment', function () {
    $user = User::factory()->create();
    Order::factory(2)->status(OrderStatus::Paid)->create();
    Order::factory()->fulfilled()->create();
    Order::factory()->status(OrderStatus::Cancelled)->create();

    $response = $this
        ->actingAs($user)
        ->get(route('admin.orders.index'));

    $response->assertInertia(fn (Assert $page) => $page->where('ordersAwaitingFulfilment', 2));
});
