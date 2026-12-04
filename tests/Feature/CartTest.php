<?php

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Currency;
use App\Models\ProductPrice;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * Create a cart with two products: one priced in the cart's currency
 * (an older and a current price) and one priced only in another currency.
 */
function cartWithPricedAndUnpricedProducts(): Cart
{
    $cart = Cart::factory()->create();
    $oldPrice = ProductPrice::factory()->create(['currency_id' => $cart->currency_id, 'net' => 500]);
    $currentPrice = ProductPrice::factory()->create([
        'product_id' => $oldPrice->product_id,
        'currency_id' => $cart->currency_id,
        'tax_id' => $oldPrice->tax_id,
        'net' => 1000,
        'gross' => 1230,
    ]);
    $priceInOtherCurrency = ProductPrice::factory()->create(['currency_id' => Currency::factory()]);
    CartItem::factory()->for($cart)->create(['product_id' => $currentPrice->product_id, 'quantity' => 2]);
    CartItem::factory()->for($cart)->create(['product_id' => $priceInOtherCurrency->product_id, 'quantity' => 1]);

    return $cart;
}

test('the carts index page lists carts with their product count and total at current prices', function () {
    $user = User::factory()->create();
    cartWithPricedAndUnpricedProducts();

    $response = $this
        ->actingAs($user)
        ->get(route('admin.carts.index'));

    $response->assertInertia(fn (Assert $page) => $page
        ->component('admin/carts/Index')
        ->where('carts.data.0.productsCount', 2)
        ->where('carts.data.0.unitsCount', 3)
        ->where('carts.data.0.totalGross', 2460)
        ->missing('carts.data.0.items')
        ->missing('carts.data.0.sessionId')
    );
});

test('carts can be sorted by their product count', function () {
    $user = User::factory()->create();
    $fewerProducts = CartItem::factory()->create()->cart;
    $moreProducts = Cart::factory()->create();
    CartItem::factory(2)->for($moreProducts)->create();

    $response = $this
        ->actingAs($user)
        ->get(route('admin.carts.index', ['sort' => 'products', 'direction' => 'desc']));

    $response->assertInertia(fn (Assert $page) => $page
        ->where('carts.data.0.id', $moreProducts->id)
        ->where('carts.data.1.id', $fewerProducts->id)
        ->where('filters.sort', 'products')
        ->where('filters.direction', 'desc')
    );
});

test('guests cannot access carts', function () {
    $response = $this->get(route('admin.carts.index'));

    $response->assertRedirect(route('login'));
});

test('the cart details price items at the current price in the cart currency and leave unpriced items out of the totals', function () {
    $user = User::factory()->create();
    $cart = cartWithPricedAndUnpricedProducts();

    $response = $this
        ->actingAs($user)
        ->getJson(route('admin.carts.show', $cart));

    $response
        ->assertOk()
        ->assertJsonCount(2, 'items')
        ->assertJsonPath('items.0.gross', 1230)
        ->assertJsonPath('items.1.gross', null)
        ->assertJsonPath('totalNet', 2000)
        ->assertJsonPath('totalGross', 2460)
        ->assertJsonMissingPath('sessionId');
});

test('guests cannot read cart details', function () {
    $cart = Cart::factory()->create();

    $response = $this->getJson(route('admin.carts.show', $cart));

    $response->assertUnauthorized();
});

test('carts can be deleted with their reserved products', function () {
    $user = User::factory()->create();
    $item = CartItem::factory()->create();

    $response = $this
        ->actingAs($user)
        ->delete(route('admin.carts.destroy', $item->cart_id));

    $response->assertRedirect();
    $this->assertDatabaseMissing('carts', ['id' => $item->cart_id]);
    $this->assertDatabaseMissing('cart_items', ['id' => $item->id]);
});

test('the carts listing tells paid carts from reserving and expired ones', function (string $state, string $status, bool $hasPaidAt) {
    $user = User::factory()->create();
    $cart = Cart::factory()->when($state !== 'reserving', fn ($factory) => $factory->{$state}())->create();

    $response = $this
        ->actingAs($user)
        ->get(route('admin.carts.index'));

    $response->assertInertia(fn (Assert $page) => $page
        ->where('carts.data.0.id', $cart->id)
        ->where('carts.data.0.status', $status)
        ->where('carts.data.0.paidAt', fn (?string $paidAt): bool => ($paidAt !== null) === $hasPaidAt)
    );
})->with([
    'paid' => ['paid', 'paid', true],
    'fresh' => ['reserving', 'reserving', false],
    'expired' => ['expired', 'expired', false],
]);

test('carts can be sorted by their units and their total at current prices', function (string $column) {
    $user = User::factory()->create();
    $smaller = CartItem::factory()->create(['quantity' => 1]);
    ProductPrice::factory()->create(['product_id' => $smaller->product_id, 'currency_id' => $smaller->cart->currency_id, 'gross' => 1000]);
    $larger = CartItem::factory()->create(['quantity' => 3]);
    ProductPrice::factory()->create(['product_id' => $larger->product_id, 'currency_id' => $larger->cart->currency_id, 'gross' => 1000]);

    $response = $this
        ->actingAs($user)
        ->get(route('admin.carts.index', ['sort' => $column, 'direction' => 'desc']));

    $response->assertInertia(fn (Assert $page) => $page
        ->where('carts.data.0.id', $larger->cart_id)
        ->where('carts.data.0.totalGross', 3000)
        ->where('carts.data.1.id', $smaller->cart_id)
    );
})->with(['units', 'total']);
