<?php

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Category;
use App\Models\Currency;
use App\Models\Product;
use App\Models\ProductPrice;
use App\Queries\Currencies\FindShopCurrency;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;

test('the home page shows promoted and newest products priced in the default currency', function () {
    $currency = Currency::factory()->default()->create(['code' => 'PLN']);
    $category = Category::factory()->create(['slug' => 'books']);
    $promoted = productForSale(
        $currency,
        ['is_promotion' => true, 'default_category_id' => $category->id],
        ['net' => 1000, 'gross' => 1230, 'tax_rate' => 23],
    );
    $regular = productForSale($currency, ['is_promotion' => false]);
    productForSale(Currency::factory()->create(), ['is_promotion' => true]);

    $response = $this->get(route('home'));

    $response->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('shop/Home')
        ->has('promotions', 1)
        ->where('promotions.0.id', $promoted->id)
        ->where('promotions.0.categorySlug', 'books')
        ->where('promotions.0.price', ['taxRate' => 23, 'net' => 1000, 'gross' => 1230])
        ->has('products', 2)
        ->where('products.0.id', $regular->id)
        ->where('products.1.id', $promoted->id)
        ->where('shop.currency.code', 'PLN')
        ->where('shop.purchaseType', 'private')
        ->where('shop.cartItemsCount', 0)
    );
});

test('the home page lists at most eight products', function () {
    $currency = Currency::factory()->default()->create();
    foreach (range(1, 9) as $i) {
        productForSale($currency);
    }

    $response = $this->get(route('home'));

    $response->assertInertia(fn (Assert $page) => $page->has('products', 8));
});

test('the home page leaves out products without an active category', function () {
    $currency = Currency::factory()->default()->create();
    productForSale($currency, ['default_category_id' => Category::factory()->inactive()]);
    ProductPrice::factory()->create([
        'product_id' => Product::factory()->create(['default_category_id' => null]),
        'currency_id' => $currency->id,
    ]);

    $response = $this->get(route('home'));

    $response->assertInertia(fn (Assert $page) => $page->has('products', 0));
});

test('the home page shows prices in the currency the buyer chose', function () {
    Currency::factory()->default()->create();
    $euro = Currency::factory()->create(['code' => 'EUR']);
    $product = productForSale($euro);

    $response = $this
        ->withSession([FindShopCurrency::SESSION_KEY => $euro->id])
        ->get(route('home'));

    $response->assertInertia(fn (Assert $page) => $page
        ->where('shop.currency.code', 'EUR')
        ->has('products', 1)
        ->where('products.0.id', $product->id)
    );
});

test('the home page falls back to the default currency when the chosen one is inactive', function () {
    Currency::factory()->default()->create(['code' => 'PLN']);
    $inactive = Currency::factory()->inactive()->create();

    $response = $this
        ->withSession([FindShopCurrency::SESSION_KEY => $inactive->id])
        ->get(route('home'));

    $response->assertInertia(fn (Assert $page) => $page->where('shop.currency.code', 'PLN'));
});

test('the shop layout gets the active categories and the units in the buyer\'s cart', function () {
    $sessionId = Str::random(40);
    $cart = Cart::factory()->create(['session_id' => $sessionId]);
    CartItem::factory()->for($cart)->create(['quantity' => 2]);
    CartItem::factory()->for($cart)->create(['quantity' => 3]);
    CartItem::factory()->create(['quantity' => 7]);
    $active = Category::factory()->create();
    Category::factory()->inactive()->create();

    $response = $this
        ->withCookie(config('session.cookie'), $sessionId)
        ->get(route('home'));

    $response->assertInertia(fn (Assert $page) => $page
        ->where('shop.cartItemsCount', 5)
        ->has('shop.categories', 1)
        ->where('shop.categories.0.id', $active->id)
    );
});
