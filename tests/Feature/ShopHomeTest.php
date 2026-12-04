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
    $promoted = ProductPrice::factory()->create([
        'product_id' => Product::factory()->create(['is_promotion' => true]),
        'currency_id' => $currency->id,
        'net' => 1000,
        'gross' => 1230,
    ]);
    $regular = ProductPrice::factory()->create([
        'product_id' => Product::factory()->create(['is_promotion' => false]),
        'currency_id' => $currency->id,
    ]);
    ProductPrice::factory()->create([
        'product_id' => Product::factory()->create(['is_promotion' => true]),
        'currency_id' => Currency::factory(),
    ]);

    $response = $this->get(route('home'));

    $response->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('shop/Home')
        ->has('promotions', 1)
        ->where('promotions.0.id', $promoted->product_id)
        ->where('promotions.0.price', ['taxRate' => $promoted->tax_rate, 'net' => 1000, 'gross' => 1230])
        ->has('products', 2)
        ->where('products.0.id', $regular->product_id)
        ->where('products.1.id', $promoted->product_id)
        ->where('shop.currency.code', 'PLN')
        ->where('shop.cartItemsCount', 0)
    );
});

test('the home page lists at most eight products', function () {
    $currency = Currency::factory()->default()->create();
    ProductPrice::factory(9)->create(['currency_id' => $currency->id]);

    $response = $this->get(route('home'));

    $response->assertInertia(fn (Assert $page) => $page->has('products', 8));
});

test('the home page lists only the products of the chosen active category', function () {
    $currency = Currency::factory()->default()->create();
    $category = Category::factory()->create(['slug' => 'books', 'is_active' => true]);
    $inCategory = ProductPrice::factory()->create([
        'product_id' => Product::factory()->create(['default_category_id' => $category->id]),
        'currency_id' => $currency->id,
    ]);
    ProductPrice::factory()->create(['currency_id' => $currency->id]);

    $response = $this->get(route('home', ['category' => 'books']));

    $response->assertInertia(fn (Assert $page) => $page
        ->has('products', 1)
        ->where('products.0.id', $inCategory->product_id)
        ->where('category.slug', 'books')
    );
});

test('the home page shows prices in the currency the buyer chose', function () {
    Currency::factory()->default()->create();
    $euro = Currency::factory()->create(['code' => 'EUR']);
    $price = ProductPrice::factory()->create(['currency_id' => $euro->id]);

    $response = $this
        ->withSession([FindShopCurrency::SESSION_KEY => $euro->id])
        ->get(route('home'));

    $response->assertInertia(fn (Assert $page) => $page
        ->where('shop.currency.code', 'EUR')
        ->has('products', 1)
        ->where('products.0.id', $price->product_id)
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
    $active = Category::factory()->create(['is_active' => true]);
    Category::factory()->create(['is_active' => false]);

    $response = $this
        ->withCookie(config('session.cookie'), $sessionId)
        ->get(route('home'));

    $response->assertInertia(fn (Assert $page) => $page
        ->where('shop.cartItemsCount', 5)
        ->has('shop.categories', 1)
        ->where('shop.categories.0.id', $active->id)
    );
});
