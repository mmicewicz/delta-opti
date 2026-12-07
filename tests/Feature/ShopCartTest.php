<?php

use App\Enums\OrderStatus;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Currency;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductPrice;
use App\Models\ProductStock;
use App\Queries\Currencies\FindShopCurrency;
use Illuminate\Support\Str;

test('a product can be added to a new cart in the buyer\'s currency', function () {
    $sessionId = Str::random(40);
    $currency = Currency::factory()->default()->create();
    $price = ProductPrice::factory()->create(['currency_id' => $currency->id]);
    ProductStock::factory()->create(['product_id' => $price->product_id, 'quantity' => 5]);

    $response = $this
        ->withCookie(config('session.cookie'), $sessionId)
        ->from(route('home'))
        ->post(route('cart.items.store'), ['product_id' => $price->product_id, 'quantity' => 2]);

    $response->assertRedirect(route('home'))->assertSessionHasNoErrors();
    $this->assertDatabaseHas('carts', ['session_id' => $sessionId, 'currency_id' => $currency->id]);
    $this->assertDatabaseHas('cart_items', ['product_id' => $price->product_id, 'quantity' => 2]);
});

test('adding a product already in the cart adds units to it', function () {
    $sessionId = Str::random(40);
    $currency = Currency::factory()->default()->create();
    $cart = Cart::factory()->create(['session_id' => $sessionId, 'currency_id' => $currency->id]);
    $price = ProductPrice::factory()->create(['currency_id' => $currency->id]);
    ProductStock::factory()->create(['product_id' => $price->product_id, 'quantity' => 5]);
    $item = CartItem::factory()->for($cart)->create(['product_id' => $price->product_id, 'quantity' => 1]);

    $this
        ->withCookie(config('session.cookie'), $sessionId)
        ->post(route('cart.items.store'), ['product_id' => $price->product_id, 'quantity' => 3]);

    expect($item->refresh()->quantity)->toBe(4);
    $this->assertDatabaseCount('cart_items', 1);
});

test('the cart cannot hold more units than all places have in stock', function () {
    $sessionId = Str::random(40);
    $currency = Currency::factory()->default()->create();
    $cart = Cart::factory()->create(['session_id' => $sessionId, 'currency_id' => $currency->id]);
    $price = ProductPrice::factory()->create(['currency_id' => $currency->id]);
    ProductStock::factory()->create(['product_id' => $price->product_id, 'quantity' => 2]);
    ProductStock::factory()->create(['product_id' => $price->product_id, 'quantity' => 3]);
    $item = CartItem::factory()->for($cart)->create(['product_id' => $price->product_id, 'quantity' => 2]);

    $response = $this
        ->withCookie(config('session.cookie'), $sessionId)
        ->post(route('cart.items.store'), ['product_id' => $price->product_id, 'quantity' => 4]);

    $response->assertSessionHasErrors(['quantity' => 'Only 3 more units of this product are available.']);
    expect($item->refresh()->quantity)->toBe(2);
});

test('a product out of stock cannot be added to the cart', function () {
    $currency = Currency::factory()->default()->create();
    $price = ProductPrice::factory()->create(['currency_id' => $currency->id]);

    $response = $this->post(route('cart.items.store'), ['product_id' => $price->product_id, 'quantity' => 1]);

    $response->assertSessionHasErrors(['quantity' => 'There are no more units of this product available.']);
    $this->assertDatabaseCount('carts', 0);
});

test('a product priced only in another currency cannot be added to the cart', function () {
    Currency::factory()->default()->create(['code' => 'PLN']);
    $price = ProductPrice::factory()->create(['currency_id' => Currency::factory()]);
    ProductStock::factory()->create(['product_id' => $price->product_id, 'quantity' => 5]);

    $response = $this->post(route('cart.items.store'), ['product_id' => $price->product_id, 'quantity' => 1]);

    $response->assertSessionHasErrors(['product_id' => 'This product is not available in PLN.']);
    $this->assertDatabaseCount('carts', 0);
});

test('a product without any price cannot be added to the cart', function () {
    Currency::factory()->default()->create(['code' => 'PLN']);
    $product = Product::factory()->create();
    ProductStock::factory()->create(['product_id' => $product->id, 'quantity' => 5]);

    $response = $this->post(route('cart.items.store'), ['product_id' => $product->id, 'quantity' => 1]);

    $response->assertSessionHasErrors(['product_id' => 'This product is not available in PLN.']);
    $this->assertDatabaseCount('carts', 0);
});

test('the quantity added to the cart must be a positive integer', function (mixed $quantity) {
    $currency = Currency::factory()->default()->create();
    $price = ProductPrice::factory()->create(['currency_id' => $currency->id]);

    $response = $this->post(route('cart.items.store'), ['product_id' => $price->product_id, 'quantity' => $quantity]);

    $response->assertSessionHasErrors('quantity');
    $this->assertDatabaseCount('carts', 0);
})->with([0, -1, 1.5, 'abc']);

test('the buyer can switch to an active currency and their cart follows it', function () {
    $sessionId = Str::random(40);
    $default = Currency::factory()->default()->create();
    $euro = Currency::factory()->create();
    $cart = Cart::factory()->create(['session_id' => $sessionId, 'currency_id' => $default->id]);

    $response = $this
        ->withCookie(config('session.cookie'), $sessionId)
        ->from(route('home'))
        ->post(route('currency.update'), ['currency_id' => $euro->id]);

    $response->assertNoContent()->assertSessionHas(FindShopCurrency::SESSION_KEY, $euro->id);
    expect($cart->refresh()->currency_id)->toBe($euro->id);
});

test('the buyer cannot switch to an inactive currency', function () {
    Currency::factory()->default()->create();
    $inactive = Currency::factory()->inactive()->create();

    $response = $this->post(route('currency.update'), ['currency_id' => $inactive->id]);

    $response->assertSessionHasErrors('currency_id')->assertSessionMissing(FindShopCurrency::SESSION_KEY);
});

test('units reserved in other fresh carts and in orders waiting for fulfilment cannot be added', function () {
    $currency = Currency::factory()->default()->create();
    $price = ProductPrice::factory()->create(['currency_id' => $currency->id]);
    ProductStock::factory()->create(['product_id' => $price->product_id, 'quantity' => 5]);
    CartItem::factory()->for(Cart::factory())->create(['product_id' => $price->product_id, 'quantity' => 2]);
    OrderItem::factory()
        ->for(Order::factory()->status(OrderStatus::Paid))
        ->create(['product_id' => $price->product_id, 'quantity' => 2]);

    $response = $this->post(route('cart.items.store'), ['product_id' => $price->product_id, 'quantity' => 2]);

    $response->assertSessionHasErrors(['quantity' => 'Only 1 more units of this product are available.']);
});

test('expired and paid carts, fulfilled and cancelled orders reserve no units', function () {
    $currency = Currency::factory()->default()->create();
    $price = ProductPrice::factory()->create(['currency_id' => $currency->id]);
    ProductStock::factory()->create(['product_id' => $price->product_id, 'quantity' => 5]);
    CartItem::factory()->for(Cart::factory()->expired())->create(['product_id' => $price->product_id, 'quantity' => 1]);
    CartItem::factory()->for(Cart::factory()->paid())->create(['product_id' => $price->product_id, 'quantity' => 1]);
    OrderItem::factory()->for(Order::factory()->fulfilled())->create(['product_id' => $price->product_id, 'quantity' => 1]);
    OrderItem::factory()
        ->for(Order::factory()->status(OrderStatus::Cancelled))
        ->create(['product_id' => $price->product_id, 'quantity' => 1]);

    $response = $this->post(route('cart.items.store'), ['product_id' => $price->product_id, 'quantity' => 5]);

    $response->assertSessionHasNoErrors();
});

test('changing the cart does not renew its reservation', function () {
    $sessionId = Str::random(40);
    $currency = Currency::factory()->default()->create();
    $cart = Cart::factory()->expired()->create(['session_id' => $sessionId, 'currency_id' => $currency->id]);
    $price = ProductPrice::factory()->create(['currency_id' => $currency->id]);
    ProductStock::factory()->create(['product_id' => $price->product_id, 'quantity' => 5]);

    $this
        ->withCookie(config('session.cookie'), $sessionId)
        ->post(route('cart.items.store'), ['product_id' => $price->product_id, 'quantity' => 1])
        ->assertSessionHasNoErrors();

    expect($cart->refresh()->isReserving())->toBeFalse()
        ->and($cart->items()->sole()->quantity)->toBe(1);
});

test('one address can change carts only a limited number of times a minute', function () {
    config(['shop.cart_changes_per_minute' => 2]);
    $currency = Currency::factory()->default()->create();
    $price = ProductPrice::factory()->create(['currency_id' => $currency->id]);
    ProductStock::factory()->create(['product_id' => $price->product_id, 'quantity' => 5]);
    $addOne = fn () => $this->post(route('cart.items.store'), ['product_id' => $price->product_id, 'quantity' => 1]);

    $addOne()->assertRedirect();
    $addOne()->assertRedirect();
    $addOne()->assertTooManyRequests();
});
