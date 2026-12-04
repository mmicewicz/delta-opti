<?php

use App\Models\Currency;
use App\Models\ProductPrice;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->nbpTable = [[
        'effectiveDate' => '2026-12-04',
        'rates' => [
            ['code' => 'EUR', 'mid' => 4.25],
        ],
    ]];
});

test('products show the price set for each currency , convert the base price at the nbp rate for the others and skip currencies nbp does not quote', function () {
    Http::fake(['api.nbp.pl/*' => Http::response($this->nbpTable)]);
    $pln = Currency::factory()->default()->create(['code' => 'PLN']);
    $eur = Currency::factory()->create(['code' => 'EUR']);
    Currency::factory()->create(['code' => 'USD']);
    $converted = productForSale($pln, ['is_featured' => true], ['tax_rate' => 23, 'net' => 10000, 'gross' => 12300]);
    $setInEuro = productForSale($pln, ['is_featured' => true], ['tax_rate' => 23, 'net' => 10000, 'gross' => 12300]);
    ProductPrice::factory()->create([
        'product_id' => $setInEuro->id,
        'currency_id' => $eur->id,
        'tax_id' => $setInEuro->prices()->value('tax_id'),
        'tax_rate' => 23,
        'net' => 2000,
        'gross' => 2460,
    ]);

    $response = $this->get(route('home'));

    $response->assertInertia(fn (Assert $page) => $page
        ->where('products.0.id', $setInEuro->id)
        ->where('products.0.prices', [
            ['currencyId' => $pln->id, 'taxRate' => 23, 'net' => 10000, 'gross' => 12300, 'isConverted' => false],
            ['currencyId' => $eur->id, 'taxRate' => 23, 'net' => 2000, 'gross' => 2460, 'isConverted' => false],
        ])
        ->where('products.1.id', $converted->id)
        ->where('products.1.prices', [
            ['currencyId' => $pln->id, 'taxRate' => 23, 'net' => 10000, 'gross' => 12300, 'isConverted' => false],
            ['currencyId' => $eur->id, 'taxRate' => 23, 'net' => 2353, 'gross' => 2894, 'isConverted' => true],
        ])
    );
});

test('a product priced only in another currency is still for sale and converted to the default one', function () {
    Http::fake(['api.nbp.pl/*' => Http::response($this->nbpTable)]);
    $pln = Currency::factory()->default()->create(['code' => 'PLN']);
    $eur = Currency::factory()->create(['code' => 'EUR']);
    $product = productForSale($eur, ['is_featured' => true], ['tax_rate' => 8, 'net' => 1000, 'gross' => 1080]);

    $response = $this->get(route('home'));

    $response->assertInertia(fn (Assert $page) => $page
        ->where('products.0.id', $product->id)
        ->where('products.0.prices', [
            ['currencyId' => $pln->id, 'taxRate' => 8, 'net' => 4250, 'gross' => 4590, 'isConverted' => true],
            ['currencyId' => $eur->id, 'taxRate' => 8, 'net' => 1000, 'gross' => 1080, 'isConverted' => false],
        ])
    );
});

test('prices are only shown in the set currency when the nbp rates are unavailable', function () {
    Http::fake(['api.nbp.pl/*' => Http::response(status: 500)]);
    $pln = Currency::factory()->default()->create(['code' => 'PLN']);
    Currency::factory()->create(['code' => 'EUR']);
    productForSale($pln, ['is_featured' => true], ['tax_rate' => 23, 'net' => 10000, 'gross' => 12300]);

    $response = $this->get(route('home'));

    $response->assertInertia(fn (Assert $page) => $page
        ->has('products.0.prices', 1)
        ->where('products.0.prices.0.currencyId', $pln->id)
    );
});
