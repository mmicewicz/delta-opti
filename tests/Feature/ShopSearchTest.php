<?php

use App\Models\Category;
use App\Models\Currency;
use App\Models\Product;
use Inertia\Testing\AssertableInertia as Assert;

test('the search finds the products for sale by name or SKU', function () {
    $currency = Currency::factory()->default()->create();
    $byName = productForSale($currency, ['name' => 'Leather Wallet', 'sku' => 'AAA-1']);
    $bySku = productForSale($currency, ['name' => 'Canvas Bag', 'sku' => 'WALLET-2']);
    productForSale($currency, ['name' => 'Wool Scarf', 'sku' => 'BBB-3']);
    Product::factory()->create(['name' => 'Wallet without a price', 'default_category_id' => Category::factory()]);
    productForSale($currency, ['name' => 'Wallet in a hidden category', 'default_category_id' => Category::factory()->inactive()]);

    $response = $this->get(route('search', ['q' => ' wallet ']));

    $response->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('shop/Search')
        ->where('search', 'wallet')
        ->has('products.data', 2)
        ->where('products.data.0.id', $bySku->id)
        ->where('products.data.1.id', $byName->id)
    );
});

test('the search treats the like wildcards as plain text', function () {
    $currency = Currency::factory()->default()->create();
    $discounted = productForSale($currency, ['name' => '50% off bag']);
    productForSale($currency, ['name' => '50 shades bag']);

    $response = $this->get(route('search', ['q' => '50%']));

    $response->assertInertia(fn (Assert $page) => $page
        ->has('products.data', 1)
        ->where('products.data.0.id', $discounted->id)
    );
});

test('the search without a phrase lists no products', function () {
    $currency = Currency::factory()->default()->create();
    productForSale($currency);

    $response = $this->get(route('search', ['q' => '   ']));

    $response->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('shop/Search')
        ->where('search', '')
        ->where('products', null)
    );
});

test('the search finds a product by a pasted SKU with its label', function (string $pasted) {
    $currency = Currency::factory()->default()->create();
    $product = productForSale($currency, ['sku' => 'TZV-78438']);
    productForSale($currency, ['sku' => 'ABC-12345']);

    $response = $this->get(route('search', ['q' => $pasted]));

    $response->assertInertia(fn (Assert $page) => $page
        ->where('search', 'TZV-78438')
        ->has('products.data', 1)
        ->where('products.data.0.id', $product->id)
    );
})->with([
    'colon' => 'SKU: TZV-78438',
    'lower case, no space' => 'sku:TZV-78438',
    'hash' => 'SKU #TZV-78438',
    'number label' => 'Nr SKU: TZV-78438',
    'pasted whitespace' => "\u{00A0}SKU:\t TZV-78438 \n",
]);

test('the search keeps a phrase that only starts with the letters sku', function () {
    $currency = Currency::factory()->default()->create();
    $product = productForSale($currency, ['name' => 'Skull mug']);

    $response = $this->get(route('search', ['q' => 'Skull']));

    $response->assertInertia(fn (Assert $page) => $page
        ->where('search', 'Skull')
        ->where('products.data.0.id', $product->id)
    );
});
