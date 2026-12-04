<?php

use App\Enums\OrderStatus;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Category;
use App\Models\Currency;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductStock;
use Illuminate\Support\Str;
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
        ->where('product.prices.0.gross', 1080)
        ->where('product.category.slug', 'lamps')
        ->where('product.stock', 7)
    );
});

test('the product page has no prices when the product has none set', function () {
    Currency::factory()->default()->create();
    $product = Product::factory()->for(Category::factory(), 'defaultCategory')->create();

    $response = $this->get(route('products.show', [$product->defaultCategory, $product]));

    $response->assertInertia(fn (Assert $page) => $page->where('product.prices', []));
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

test('the product page shows only the units the buyer can still add, less what carts and waiting orders reserve', function () {
    $sessionId = Str::random(40);
    $currency = Currency::factory()->default()->create();
    $product = productForSale($currency);
    ProductStock::factory()->create(['product_id' => $product->id, 'quantity' => 10]);
    CartItem::factory()
        ->for(Cart::factory()->create(['session_id' => $sessionId, 'currency_id' => $currency->id]))
        ->create(['product_id' => $product->id, 'quantity' => 1]);
    CartItem::factory()->for(Cart::factory())->create(['product_id' => $product->id, 'quantity' => 2]);
    OrderItem::factory()
        ->for(Order::factory()->status(OrderStatus::Paid))
        ->create(['product_id' => $product->id, 'quantity' => 3]);

    $response = $this
        ->withCookie(config('session.cookie'), $sessionId)
        ->get(route('products.show', [$product->defaultCategory, $product]));

    $response->assertInertia(fn (Assert $page) => $page->where('product.stock', 4));
});
