<?php

use App\Enums\CacheKey;
use App\Models\Carrier;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Category;
use App\Models\Currency;
use App\Models\ProductPrice;
use App\Models\ProductStock;
use App\Models\User;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;

test('the shop pages are served from the cache until the product is changed in the admin panel', function () {
    $currency = Currency::factory()->default()->create();
    $category = Category::factory()->create(['slug' => 'lamps']);
    $product = productForSale($currency, [
        'name' => 'Red lamp',
        'slug' => 'red-lamp',
        'default_category_id' => $category->id,
        'is_featured' => true,
    ]);
    $pages = [
        [route('home'), 'products.0.name'],
        [route('categories.show', $category), 'products.data.0.name'],
        [route('products.show', [$category, $product]), 'product.name'],
    ];

    foreach ($pages as [$url]) {
        $this->get($url)->assertOk();
    }

    $product->update(['name' => 'Changed behind the cache']);

    foreach ($pages as [$url, $prop]) {
        $this->get($url)->assertInertia(fn (Assert $page) => $page->where($prop, 'Red lamp'));
    }

    $this
        ->actingAs(User::factory()->create())
        ->patch(route('admin.products.update', $product), [
            'name' => 'Blue lamp',
            'sku' => $product->sku,
            'slug' => 'red-lamp',
            'default_category_id' => $category->id,
            'is_featured' => '1',
        ])
        ->assertSessionHasNoErrors();

    foreach ($pages as [$url, $prop]) {
        $this->get($url)->assertInertia(fn (Assert $page) => $page->where($prop, 'Blue lamp'));
    }
});

test('a category changed in the admin panel reaches the cached navigation and product cards', function () {
    $currency = Currency::factory()->default()->create();
    $category = Category::factory()->create(['name' => 'Lamps', 'slug' => 'lamps']);
    productForSale($currency, ['default_category_id' => $category->id, 'is_featured' => true]);
    $this->get(route('home'))->assertOk();

    $this
        ->actingAs(User::factory()->create())
        ->patch(route('admin.categories.update', $category), [
            'name' => 'Lights',
            'slug' => 'lights',
            'is_active' => 'on',
        ])
        ->assertSessionHasNoErrors();

    $this->get(route('home'))->assertInertia(fn (Assert $page) => $page
        ->where('shop.categories.0.name', 'Lights')
        ->where('products.0.categorySlug', 'lights')
    );
});

test('a currency deactivated in the admin panel leaves the cached currency list and prices', function () {
    $pln = Currency::factory()->default()->create(['code' => 'PLN']);
    $eur = Currency::factory()->create(['code' => 'EUR', 'name' => 'Euro', 'symbol' => '€']);
    $product = productForSale($pln, ['is_featured' => true]);
    ProductPrice::factory()->create(['product_id' => $product->id, 'currency_id' => $eur->id]);
    $this->get(route('home'))->assertInertia(fn (Assert $page) => $page
        ->has('shop.currencies', 2)
        ->has('products.0.prices', 2)
    );

    $this
        ->actingAs(User::factory()->create())
        ->patch(route('admin.currencies.update', $eur), [
            'code' => 'EUR',
            'name' => 'Euro',
            'symbol' => '€',
        ])
        ->assertSessionHasNoErrors();

    $this->get(route('home'))->assertInertia(fn (Assert $page) => $page
        ->has('shop.currencies', 1)
        ->where('products.0.prices.0.currencyId', $pln->id)
        ->has('products.0.prices', 1)
    );
});

test('a carrier changed in the admin panel reaches the cached checkout', function () {
    $sessionId = Str::random(40);
    $currency = Currency::factory()->default()->create();
    $product = productForSale($currency);
    ProductStock::factory()->create(['product_id' => $product->id, 'quantity' => 5]);
    CartItem::factory()
        ->for(Cart::factory()->create(['session_id' => $sessionId, 'currency_id' => $currency->id]))
        ->create(['product_id' => $product->id, 'quantity' => 1]);
    $carrier = Carrier::factory()->create(['name' => 'DPD', 'is_active' => true]);
    $this->withCookie(config('session.cookie'), $sessionId)->get(route('checkout.create'))->assertOk();

    $this
        ->actingAs(User::factory()->create())
        ->patch(route('admin.carriers.update', $carrier), [
            'name' => 'DPD Pickup',
            'logo_url' => 'https://example.com/dpd.svg',
            'is_active' => 'on',
        ])
        ->assertSessionHasNoErrors();

    $this
        ->withCookie(config('session.cookie'), $sessionId)
        ->get(route('checkout.create'))
        ->assertInertia(fn (Assert $page) => $page->where('carriers.0.name', 'DPD Pickup'));
});

test('the product stock is never served from the cache', function () {
    $currency = Currency::factory()->default()->create();
    $product = productForSale($currency);
    ProductStock::factory()->create(['product_id' => $product->id, 'quantity' => 3]);
    $url = route('products.show', [$product->defaultCategory, $product]);
    $this->get($url)->assertInertia(fn (Assert $page) => $page->where('product.stock', 3));

    ProductStock::factory()->create(['product_id' => $product->id, 'quantity' => 4]);

    $this->get($url)->assertInertia(fn (Assert $page) => $page->where('product.stock', 7));
});

test('a warm cache serves the shop pages without querying the currencies', function () {
    $currency = Currency::factory()->default()->create();
    Currency::factory()->count(2)->create();
    $category = Category::factory()->create();
    productForSale($currency, ['default_category_id' => $category->id, 'is_featured' => true, 'is_in_slider' => true, 'is_promotion' => true]);
    $this->get(route('home'))->assertOk();
    $this->get(route('categories.show', $category))->assertOk();
    $currencyQueries = 0;
    DB::listen(function (QueryExecuted $query) use (&$currencyQueries): void {
        $currencyQueries += str_contains($query->sql, '`currencies`') ? 1 : 0;
    });

    $this->get(route('home'))->assertOk();
    $this->get(route('categories.show', $category))->assertOk();

    expect($currencyQueries)->toBe(0);
});

test('a fresh nbp table replaces the cached converted prices', function () {
    Http::fakeSequence('api.nbp.pl/*')
        ->push([['effectiveDate' => '2026-12-03', 'rates' => [['code' => 'EUR', 'mid' => 4.0]]]])
        ->push([['effectiveDate' => '2026-12-04', 'rates' => [['code' => 'EUR', 'mid' => 5.0]]]]);
    $pln = Currency::factory()->default()->create(['code' => 'PLN']);
    Currency::factory()->create(['code' => 'EUR']);
    productForSale($pln, ['is_featured' => true], ['tax_rate' => 0, 'net' => 2000, 'gross' => 2000]);
    $this->get(route('home'))->assertInertia(fn (Assert $page) => $page->where('products.0.prices.1.net', 500));

    CacheKey::NbpExchangeRates->store()->forget(CacheKey::NbpExchangeRates->key());
    $this->actingAs(User::factory()->create())->getJson(route('admin.exchange-rates.index'))->assertOk();

    $this->get(route('home'))->assertInertia(fn (Assert $page) => $page->where('products.0.prices.1.net', 400));
});
