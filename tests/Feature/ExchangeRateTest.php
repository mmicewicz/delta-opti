<?php

use App\Models\User;
use Illuminate\Support\Facades\Http;

/**
 * @return list<array<string, mixed>>
 */
function nbpTableA(): array
{
    return [[
        'table' => 'A',
        'no' => '235/A/NBP/2026',
        'effectiveDate' => '2026-12-03',
        'rates' => [
            ['currency' => 'euro', 'code' => 'EUR', 'mid' => 4.2512],
            ['currency' => 'dolar amerykański', 'code' => 'USD', 'mid' => 3.6421],
        ],
    ]];
}

test('the nbp exchange rates are returned in pln with pln itself as 1', function () {
    Http::fake(['api.nbp.pl/*' => Http::response(nbpTableA())]);
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->getJson(route('admin.exchange-rates.index'));

    $response
        ->assertOk()
        ->assertExactJson([
            'date' => '2026-12-03',
            'rates' => ['PLN' => 1, 'EUR' => 4.2512, 'USD' => 3.6421],
        ]);
});

test('the nbp exchange rates are cached between requests', function () {
    Http::fake(['api.nbp.pl/*' => Http::response(nbpTableA())]);
    $user = User::factory()->create();

    $this->actingAs($user)->getJson(route('admin.exchange-rates.index'))->assertOk();
    $this->actingAs($user)->getJson(route('admin.exchange-rates.index'))->assertOk();

    Http::assertSentCount(1);
});

test('an nbp failure is reported and not cached', function () {
    Http::fakeSequence('api.nbp.pl/*')
        ->push('Service unavailable', 503)
        ->push('Service unavailable', 503)
        ->push('Service unavailable', 503)
        ->push(nbpTableA());
    $user = User::factory()->create();

    $this
        ->actingAs($user)
        ->getJson(route('admin.exchange-rates.index'))
        ->assertServiceUnavailable();

    $this
        ->actingAs($user)
        ->getJson(route('admin.exchange-rates.index'))
        ->assertOk()
        ->assertJsonPath('rates.EUR', 4.2512);
});

test('guests cannot read the exchange rates', function () {
    Http::preventStrayRequests();

    $response = $this->getJson(route('admin.exchange-rates.index'));

    $response->assertUnauthorized();
});
