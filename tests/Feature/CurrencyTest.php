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

test('unverified users cannot access currencies', function () {
    $user = User::factory()->unverified()->create();

    $response = $this
        ->actingAs($user)
        ->get(route('admin.currencies.index'));

    $response->assertRedirect(route('verification.notice'));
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
    Currency::factory()->default()->create();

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

test('currency codes are stored in uppercase', function () {
    $user = User::factory()->create();

    $this
        ->actingAs($user)
        ->post(route('admin.currencies.store'), [
            'code' => 'eur',
            'name' => 'Euro',
            'symbol' => '€',
        ]);

    $this->assertDatabaseHas('currencies', ['code' => 'EUR']);
});

test('currency code uniqueness is case insensitive', function () {
    $user = User::factory()->create();
    Currency::factory()->create(['code' => 'PLN']);

    $response = $this
        ->actingAs($user)
        ->post(route('admin.currencies.store'), [
            'code' => 'pln',
            'name' => 'Polski złoty',
            'symbol' => 'zł',
        ]);

    $response->assertSessionHasErrors('code');
});

test('currency codes must contain only letters', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->post(route('admin.currencies.store'), [
            'code' => 'E1€',
            'name' => 'Invalid',
            'symbol' => '?',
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

test('the first currency becomes the default one', function () {
    $user = User::factory()->create();

    $this
        ->actingAs($user)
        ->post(route('admin.currencies.store'), [
            'code' => 'PLN',
            'name' => 'Polski złoty',
            'symbol' => 'zł',
        ]);

    $this->assertDatabaseHas('currencies', [
        'code' => 'PLN',
        'is_default' => true,
        'is_active' => true,
    ]);
});

test('a currency added next to the default one is not the default', function () {
    $user = User::factory()->create();
    Currency::factory()->default()->create(['code' => 'PLN']);

    $this
        ->actingAs($user)
        ->post(route('admin.currencies.store'), [
            'code' => 'EUR',
            'name' => 'Euro',
            'symbol' => '€',
            'is_active' => 'on',
        ]);

    $this->assertDatabaseHas('currencies', ['code' => 'EUR', 'is_default' => false]);
    $this->assertDatabaseHas('currencies', ['code' => 'PLN', 'is_default' => true]);
});

test('making a currency the default one takes the role from the previous default', function () {
    $user = User::factory()->create();
    $previousDefault = Currency::factory()->default()->create();
    $currency = Currency::factory()->create();

    $this
        ->actingAs($user)
        ->patch(route('admin.currencies.update', $currency), [
            'code' => $currency->code,
            'name' => $currency->name,
            'symbol' => $currency->symbol,
            'is_active' => 'on',
            'is_default' => 'on',
        ])
        ->assertSessionHasNoErrors();

    expect($currency->fresh()->is_default)->toBeTrue()
        ->and($previousDefault->fresh()->is_default)->toBeFalse()
        ->and(Currency::query()->where('is_default', true)->count())->toBe(1);
});

test('the default currency must be active', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->post(route('admin.currencies.store'), [
            'code' => 'EUR',
            'name' => 'Euro',
            'symbol' => '€',
            'is_default' => 'on',
        ]);

    $response->assertSessionHasErrors('is_active');
});

test('the default currency cannot stop being the default one on its own', function () {
    $user = User::factory()->create();
    $currency = Currency::factory()->default()->create();

    $response = $this
        ->actingAs($user)
        ->patch(route('admin.currencies.update', $currency), [
            'code' => $currency->code,
            'name' => $currency->name,
            'symbol' => $currency->symbol,
            'is_active' => 'on',
        ]);

    $response->assertSessionHasErrors('is_default');
    expect($currency->fresh()->is_default)->toBeTrue();
});

test('deleting the default currency makes an active currency the default one', function () {
    $user = User::factory()->create();
    $default = Currency::factory()->default()->create(['code' => 'PLN']);
    Currency::factory()->inactive()->create(['code' => 'CHF']);
    $active = Currency::factory()->create(['code' => 'USD']);

    $this
        ->actingAs($user)
        ->delete(route('admin.currencies.destroy', $default));

    expect($active->fresh()->is_default)->toBeTrue()
        ->and(Currency::query()->where('is_default', true)->count())->toBe(1);
});
