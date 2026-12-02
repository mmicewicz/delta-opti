<?php

use App\Models\Currency;
use App\Models\User;

test('the currencies index page can be rendered', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->get(route('admin.currencies.index'));

    $response->assertOk();
});

test('guests cannot access currencies', function () {
    $response = $this->get(route('admin.currencies.index'));

    $response->assertRedirect(route('login'));
});

test('currencies can be created', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->post(route('admin.currencies.store'), [
            'code' => 'EUR',
            'name' => 'Euro',
            'symbol' => '€',
            'is_active' => 'on',
        ]);

    $response->assertRedirect();

    $this->assertDatabaseHas('currencies', [
        'code' => 'EUR',
        'name' => 'Euro',
        'symbol' => '€',
        'is_active' => true,
    ]);
});

test('currencies default to inactive when the active checkbox is omitted', function () {
    $user = User::factory()->create();

    $this
        ->actingAs($user)
        ->post(route('admin.currencies.store'), [
            'code' => 'EUR',
            'name' => 'Euro',
            'symbol' => '€',
        ]);

    $this->assertDatabaseHas('currencies', [
        'code' => 'EUR',
        'is_active' => false,
    ]);
});

test('creating a currency requires code, name and symbol', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->post(route('admin.currencies.store'), []);

    $response->assertSessionHasErrors(['code', 'name', 'symbol']);
});

test('currency codes must be unique', function () {
    $user = User::factory()->create();
    Currency::factory()->create(['code' => 'PLN']);

    $response = $this
        ->actingAs($user)
        ->post(route('admin.currencies.store'), [
            'code' => 'PLN',
            'name' => 'Polski złoty',
            'symbol' => 'zł',
        ]);

    $response->assertSessionHasErrors('code');
});

test('currencies can be updated', function () {
    $user = User::factory()->create();
    $currency = Currency::factory()->create(['code' => 'EUR', 'name' => 'Euro']);

    $response = $this
        ->actingAs($user)
        ->patch(route('admin.currencies.update', $currency), [
            'code' => 'EUR',
            'name' => 'Euro Updated',
            'symbol' => '€',
            'is_active' => 'on',
        ]);

    $response->assertRedirect();

    $this->assertDatabaseHas('currencies', [
        'id' => $currency->id,
        'name' => 'Euro Updated',
    ]);
});

test('a currency code unique rule ignores its own record when updating', function () {
    $user = User::factory()->create();
    $currency = Currency::factory()->create(['code' => 'EUR']);

    $response = $this
        ->actingAs($user)
        ->patch(route('admin.currencies.update', $currency), [
            'code' => 'EUR',
            'name' => $currency->name,
            'symbol' => $currency->symbol,
        ]);

    $response->assertSessionDoesntHaveErrors('code');
});

test('currencies can be deleted', function () {
    $user = User::factory()->create();
    $currency = Currency::factory()->create();

    $response = $this
        ->actingAs($user)
        ->delete(route('admin.currencies.destroy', $currency));

    $response->assertRedirect();

    $this->assertDatabaseMissing('currencies', [
        'id' => $currency->id,
    ]);
});
