<?php

use App\Models\Currency;
use App\Models\ProductPrice;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;

test('products show only the prices set for each currency, without converting them at the nbp rate', function () {
    Http::preventStrayRequests();
    $pln = Currency::factory()->default()->create(['code' => 'PLN']);
    $eur = Currency::factory()->create(['code' => 'EUR']);
    $onlyInZloty = productForSale($pln, ['is_featured' => true], ['tax_rate' => 23, 'net' => 10000, 'gross' => 12300]);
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
            ['currencyId' => $pln->id, 'taxRate' => 23, 'net' => 10000, 'gross' => 12300],
            ['currencyId' => $eur->id, 'taxRate' => 23, 'net' => 2000, 'gross' => 2460],
        ])
        ->where('products.1.id', $onlyInZloty->id)
        ->where('products.1.prices', [
            ['currencyId' => $pln->id, 'taxRate' => 23, 'net' => 10000, 'gross' => 12300],
        ])
    );
});
