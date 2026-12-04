<?php

use App\Models\Category;
use App\Models\Currency;
use App\Models\Product;
use Inertia\Testing\AssertableInertia as Assert;

test('the category page lists a page of its products for sale', function () {
    $currency = Currency::factory()->default()->create();
    $category = Category::factory()->create(['name' => 'Books', 'slug' => 'books']);
    $products = collect(range(1, 13))->map(fn () => productForSale($currency, ['default_category_id' => $category->id]));
    productForSale($currency);
    Product::factory()->create(['default_category_id' => $category->id]);

    $response = $this->get(route('categories.show', 'books'));

    $response->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('shop/categories/Show')
        ->where('category', ['name' => 'Books', 'slug' => 'books'])
        ->has('products.data', 12)
        ->where('products.data.0.id', $products->last()->id)
        ->where('products.total', 13)
        ->where('products.last_page', 2)
    );
});

test('the category page shows the next page of products', function () {
    $currency = Currency::factory()->default()->create();
    $category = Category::factory()->create();
    $oldest = productForSale($currency, ['default_category_id' => $category->id]);
    foreach (range(1, 12) as $i) {
        productForSale($currency, ['default_category_id' => $category->id]);
    }

    $response = $this->get(route('categories.show', ['category' => $category->slug, 'page' => 2]));

    $response->assertInertia(fn (Assert $page) => $page
        ->has('products.data', 1)
        ->where('products.data.0.id', $oldest->id)
    );
});

test('an inactive category is not found', function () {
    $category = Category::factory()->inactive()->create();

    $response = $this->get(route('categories.show', $category->slug));

    $response->assertNotFound();
});
