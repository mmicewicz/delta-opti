<?php

use App\Models\Category;
use App\Models\Currency;
use App\Models\Product;
use App\Models\ProductPrice;
use Inertia\Testing\AssertableInertia as Assert;

test('the product page shows the product with its price in the buyer\'s currency', function () {
    $currency = Currency::factory()->default()->create();
    $category = Category::factory()->create(['is_active' => true]);
    $product = Product::factory()->create(['slug' => 'red-lamp', 'default_category_id' => $category->id]);
    ProductPrice::factory()->create(['product_id' => $product->id, 'currency_id' => $currency->id, 'net' => 1000, 'gross' => 1080]);

    $response = $this->get(route('products.show', 'red-lamp'));

    $response->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('shop/products/Show')
        ->where('product.id', $product->id)
        ->where('product.price.gross', 1080)
        ->where('product.category.slug', $category->slug)
    );
});

test('the product page shows no price when the product is not priced in the buyer\'s currency', function () {
    Currency::factory()->default()->create();
    $product = Product::factory()->create();

    $response = $this->get(route('products.show', $product->slug));

    $response->assertInertia(fn (Assert $page) => $page->where('product.price', null));
});

test('an unknown product slug is not found', function () {
    $response = $this->get(route('products.show', 'missing'));

    $response->assertNotFound();
});
