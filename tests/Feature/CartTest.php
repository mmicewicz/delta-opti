<?php

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Currency;
use App\Models\ProductPrice;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('the carts index page can be rendered', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->get(route('admin.carts.index'));

    $response->assertInertia(fn (Assert $page) => $page->component('admin/carts/Index'));
});

test('guests cannot access carts', function () {
    $response = $this->get(route('admin.carts.index'));

    $response->assertRedirect(route('login'));
});

test('cart items are priced at the current price in the cart currency and unpriced items are left out of the totals', function () {
    $user = User::factory()->create();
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

    $response = $this
        ->actingAs($user)
        ->get(route('admin.carts.index'));

    $response->assertInertia(fn (Assert $page) => $page
        ->has('carts.data.0.items', 2)
        ->where('carts.data.0.items.0.gross', 1230)
        ->where('carts.data.0.items.1.gross', null)
        ->where('carts.data.0.totalNet', 2000)
        ->where('carts.data.0.totalGross', 2460)
    );
});
