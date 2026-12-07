<?php

use App\Models\Place;
use App\Models\User;

test('the places index page can be rendered', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->get(route('admin.places.index'));

    $response->assertOk();
});

test('guests cannot access places', function () {
    $response = $this->get(route('admin.places.index'));

    $response->assertRedirect(route('login'));
});

test('unverified users cannot access places', function () {
    $user = User::factory()->unverified()->create();

    $response = $this
        ->actingAs($user)
        ->get(route('admin.places.index'));

    $response->assertRedirect(route('verification.notice'));
});

test('places can be created', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->post(route('admin.places.store'), [
            'name' => 'Magazyn Gdańsk',
            'address' => 'ul. Długa 1',
            'city' => 'Gdańsk',
            'postal_code' => '80-827',
            'country' => 'Polska',
            'phone' => '+48 58 123 45 67',
            'email' => 'gdansk@example.com',
        ]);

    $response->assertRedirect();

    $this->assertDatabaseHas('places', [
        'name' => 'Magazyn Gdańsk',
        'address' => 'ul. Długa 1',
        'city' => 'Gdańsk',
        'postal_code' => '80-827',
        'country' => 'Polska',
        'phone' => '+48 58 123 45 67',
        'email' => 'gdansk@example.com',
    ]);
});

test('phone and email are optional', function () {
    $user = User::factory()->create();

    $this
        ->actingAs($user)
        ->post(route('admin.places.store'), [
            'name' => 'Magazyn Gdańsk',
            'address' => 'ul. Długa 1',
            'city' => 'Gdańsk',
            'postal_code' => '80-827',
            'country' => 'Polska',
            'phone' => '',
            'email' => '',
        ])
        ->assertSessionHasNoErrors();

    $this->assertDatabaseHas('places', [
        'name' => 'Magazyn Gdańsk',
        'phone' => null,
        'email' => null,
    ]);
});

test('creating a place requires name, address, city, postal code and country', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->post(route('admin.places.store'), []);

    $response->assertSessionHasErrors(['name', 'address', 'city', 'postal_code', 'country']);
});

test('place emails must be valid', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->post(route('admin.places.store'), Place::factory()->raw(['email' => 'not-an-email']));

    $response->assertSessionHasErrors('email');
});

test('places can be updated', function () {
    $user = User::factory()->create();
    $place = Place::factory()->create(['name' => 'Magazyn Łódź']);

    $response = $this
        ->actingAs($user)
        ->patch(route('admin.places.update', $place), [
            ...Place::factory()->raw(),
            'name' => 'Magazyn Łódź Updated',
        ]);

    $response->assertRedirect();

    $this->assertDatabaseHas('places', [
        'id' => $place->id,
        'name' => 'Magazyn Łódź Updated',
    ]);
});

test('places can be deleted', function () {
    $user = User::factory()->create();
    $place = Place::factory()->create();

    $response = $this
        ->actingAs($user)
        ->delete(route('admin.places.destroy', $place));

    $response->assertRedirect();

    $this->assertDatabaseMissing('places', [
        'id' => $place->id,
    ]);
});

test('a new default place takes the role over from the previous one', function () {
    $user = User::factory()->create();
    $previousDefault = Place::factory()->default()->create();

    $response = $this
        ->actingAs($user)
        ->post(route('admin.places.store'), [
            ...Place::factory()->raw(['name' => 'Magazyn Gdańsk']),
            'is_default' => 'on',
        ]);

    $response->assertRedirect()->assertSessionHasNoErrors();
    expect(Place::query()->where('is_default', true)->sole()->name)->toBe('Magazyn Gdańsk')
        ->and($previousDefault->fresh()->is_default)->toBeFalse();
});

test('a place made the default one takes the role over from the previous one', function () {
    $user = User::factory()->create();
    $previousDefault = Place::factory()->default()->create();
    $place = Place::factory()->create();

    $this->actingAs($user)->patch(route('admin.places.update', $place), [
        ...Place::factory()->raw(),
        'is_default' => 'on',
    ]);

    expect($place->fresh()->is_default)->toBeTrue()
        ->and($previousDefault->fresh()->is_default)->toBeFalse();
});

test('a place stops being the default one when the checkbox is left unchecked', function () {
    $user = User::factory()->create();
    $place = Place::factory()->default()->create();
    $attributes = Place::factory()->raw();
    unset($attributes['is_default']);

    $this->actingAs($user)->patch(route('admin.places.update', $place), $attributes);

    expect(Place::query()->where('is_default', true)->exists())->toBeFalse();
});
