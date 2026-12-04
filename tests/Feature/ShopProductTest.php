<?php

use App\Models\Category;
use App\Models\Currency;
use App\Models\Product;
use App\Models\ProductStock;
use Inertia\Testing\AssertableInertia as Assert;

test('the product page shows the product with its price in the buyer\'s currency and its stock', function () {
    $currency = Currency::factory()->default()->create();
    $category = Category::factory()->create(['slug' => 'lamps']);
    $product = productForSale(
        $currency,
        ['slug' => 'red-lamp', 'default_category_id' => $category->id],
        ['net' => 1000, 'gross' => 1080],
    );
    ProductStock::factory()->create(['product_id' => $product->id, 'quantity' => 3]);
    ProductStock::factory()->create(['product_id' => $product->id, 'quantity' => 4]);

    $response = $this->get(route('products.show', ['category' => 'lamps', 'product' => 'red-lamp']));

    $response->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('shop/products/Show')
        ->where('product.id', $product->id)
        ->where('product.price.gross', 1080)
        ->where('product.category.slug', 'lamps')
        ->where('product.stock', 7)
    );
});

test('the product page shows no price when the product is not priced in the buyer\'s currency', function () {
    Currency::factory()->default()->create();
    $product = Product::factory()->for(Category::factory(), 'defaultCategory')->create();

    $response = $this->get(route('products.show', [$product->defaultCategory, $product]));

    $response->assertInertia(fn (Assert $page) => $page->where('product.price', null));
});

test('a product is not found under another category', function () {
    $currency = Currency::factory()->default()->create();
    $product = productForSale($currency);
    $otherCategory = Category::factory()->create();

    $response = $this->get(route('products.show', [$otherCategory, $product]));

    $response->assertNotFound();
});

test('a product in an inactive category is not found', function () {
    $currency = Currency::factory()->default()->create();
    $product = productForSale($currency, ['default_category_id' => Category::factory()->inactive()]);

    $response = $this->get(route('products.show', [$product->defaultCategory, $product]));

    $response->assertNotFound();
});
