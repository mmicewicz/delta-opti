<?php

use App\Models\Currency;
use App\Models\Product;
use App\Models\ProductPrice;
use App\Models\Tax;
use App\Models\User;

test('the price history of a product in a currency is paginated by 5, newest first', function () {
    $user = User::factory()->create();
    $product = Product::factory()->create();
    $currency = Currency::factory()->create();
    $tax = Tax::factory()->create();
    $prices = ProductPrice::factory()
        ->count(7)
        ->create(['product_id' => $product->id, 'currency_id' => $currency->id, 'tax_id' => $tax->id]);
    ProductPrice::factory()->create(['currency_id' => $currency->id, 'tax_id' => $tax->id]);
    ProductPrice::factory()->create(['product_id' => $product->id, 'tax_id' => $tax->id]);

    $firstPage = $this
        ->actingAs($user)
        ->getJson(route('admin.products.prices.index', [$product, $currency]));

    $firstPage
        ->assertOk()
        ->assertJsonCount(5, 'data')
        ->assertJsonPath('data.0.id', $prices->last()->id)
        ->assertJsonPath('data.0.net', $prices->last()->net)
        ->assertJsonPath('total', 7)
        ->assertJsonPath('last_page', 2);

    $secondPage = $this
        ->actingAs($user)
        ->getJson(route('admin.products.prices.index', [$product, $currency, 'page' => 2]));

    $secondPage
        ->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('data.1.id', $prices->first()->id);
});

test('guests cannot read the price history', function () {
    $price = ProductPrice::factory()->create();

    $response = $this->getJson(route('admin.products.prices.index', [$price->product_id, $price->currency_id]));

    $response->assertUnauthorized();
});
