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

test('the home page shows each section the products marked for it', function () {
    $currency = Currency::factory()->default()->create(['code' => 'PLN']);
    $category = Category::factory()->create(['slug' => 'books']);
    $unmarked = ['is_in_slider' => false, 'is_promotion' => false, 'is_featured' => false];
    $slide = productForSale($currency, [...$unmarked, 'is_in_slider' => true, 'default_category_id' => $category->id]);
    $promoted = productForSale($currency, [...$unmarked, 'is_promotion' => true]);
    $featured = productForSale($currency, [...$unmarked, 'is_featured' => true]);
    $everywhere = productForSale($currency, ['is_in_slider' => true, 'is_promotion' => true, 'is_featured' => true]);
    productForSale($currency, $unmarked);
    Product::factory()->create([...$unmarked, 'is_in_slider' => true, 'default_category_id' => Category::factory()]);

    $response = $this->get(route('home'));

    $response->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('shop/Home')
        ->has('slides', 2)
        ->where('slides.0.id', $everywhere->id)
        ->where('slides.1.id', $slide->id)
        ->where('slides.1.categorySlug', 'books')
        ->has('promotions', 2)
        ->where('promotions.0.id', $everywhere->id)
        ->where('promotions.1.id', $promoted->id)
        ->has('products', 2)
        ->where('products.0.id', $everywhere->id)
        ->where('products.1.id', $featured->id)
        ->where('shop.currency.code', 'PLN')
        ->where('shop.purchaseType', 'private')
        ->where('shop.cartItemsCount', 0)
    );
});

test('the home page limits each section', function () {
    $currency = Currency::factory()->default()->create();
    foreach (range(1, 9) as $i) {
        productForSale($currency, ['is_in_slider' => true, 'is_promotion' => true, 'is_featured' => true]);
    }

    $response = $this->get(route('home'));

    $response->assertInertia(fn (Assert $page) => $page
        ->has('slides', 5)
        ->has('promotions', 4)
        ->has('products', 8)
    );
});

test('the home page leaves out products without an active category', function () {
    $currency = Currency::factory()->default()->create();
    productForSale($currency, ['is_featured' => true, 'default_category_id' => Category::factory()->inactive()]);
    ProductPrice::factory()->create([
        'product_id' => Product::factory()->create(['is_featured' => true, 'default_category_id' => null]),
        'currency_id' => $currency->id,
    ]);

    $response = $this->get(route('home'));

    $response->assertInertia(fn (Assert $page) => $page->has('products', 0));
});

test('the shop layout gets the currency the buyer chose', function () {
    Currency::factory()->default()->create();
    $euro = Currency::factory()->create(['code' => 'EUR']);

    $response = $this
        ->withSession([FindShopCurrency::SESSION_KEY => $euro->id])
        ->get(route('home'));

    $response->assertInertia(fn (Assert $page) => $page->where('shop.currency.code', 'EUR'));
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
