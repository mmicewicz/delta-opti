<?php

use App\Models\Carrier;
use App\Models\User;

test('the carriers index page can be rendered', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->get(route('admin.carriers.index'));

    $response->assertOk();
});

test('guests cannot access carriers', function () {
    $response = $this->get(route('admin.carriers.index'));

    $response->assertRedirect(route('login'));
});

test('unverified users cannot access carriers', function () {
    $user = User::factory()->unverified()->create();

    $response = $this
        ->actingAs($user)
        ->get(route('admin.carriers.index'));

    $response->assertRedirect(route('verification.notice'));
});

test('carriers can be created', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->post(route('admin.carriers.store'), [
            'name' => 'InPost',
            'logo_url' => 'https://example.com/inpost.svg',
            'is_active' => 'on',
        ]);

    $response->assertRedirect();

    $this->assertDatabaseHas('carriers', [
        'name' => 'InPost',
        'logo_url' => 'https://example.com/inpost.svg',
        'is_active' => true,
    ]);
});

test('carriers default to inactive when the active checkbox is omitted', function () {
    $user = User::factory()->create();

    $this
        ->actingAs($user)
        ->post(route('admin.carriers.store'), [
            'name' => 'InPost',
            'logo_url' => 'https://example.com/inpost.svg',
        ]);

    $this->assertDatabaseHas('carriers', [
        'name' => 'InPost',
        'is_active' => false,
    ]);
});

test('creating a carrier requires a name and a logo url', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->post(route('admin.carriers.store'), []);

    $response->assertSessionHasErrors(['name', 'logo_url']);
});

test('carrier logo urls must be valid http urls', function (string $logoUrl) {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->post(route('admin.carriers.store'), [
            'name' => 'InPost',
            'logo_url' => $logoUrl,
        ]);

    $response->assertSessionHasErrors('logo_url');
})->with(['not-a-url', 'javascript:alert(1)', 'ftp://example.com/logo.png']);

test('carrier names must be unique', function () {
    $user = User::factory()->create();
    Carrier::factory()->create(['name' => 'DPD']);

    $response = $this
        ->actingAs($user)
        ->post(route('admin.carriers.store'), [
            'name' => 'DPD',
            'logo_url' => 'https://example.com/dpd.svg',
        ]);

    $response->assertSessionHasErrors('name');
});

test('carriers can be updated', function () {
    $user = User::factory()->create();
    $carrier = Carrier::factory()->create(['name' => 'DPD']);

    $response = $this
        ->actingAs($user)
        ->patch(route('admin.carriers.update', $carrier), [
            'name' => 'DPD Updated',
            'logo_url' => 'https://example.com/dpd-new.svg',
        ]);

    $response->assertRedirect();

    $this->assertDatabaseHas('carriers', [
        'id' => $carrier->id,
        'name' => 'DPD Updated',
        'logo_url' => 'https://example.com/dpd-new.svg',
        'is_active' => false,
    ]);
});

test('a carrier name unique rule ignores its own record when updating', function () {
    $user = User::factory()->create();
    $carrier = Carrier::factory()->create(['name' => 'DPD']);

    $response = $this
        ->actingAs($user)
        ->patch(route('admin.carriers.update', $carrier), [
            'name' => 'DPD',
            'logo_url' => $carrier->logo_url,
        ]);

    $response->assertSessionDoesntHaveErrors('name');
});

test('carriers can be deleted', function () {
    $user = User::factory()->create();
    $carrier = Carrier::factory()->create();

    $response = $this
        ->actingAs($user)
        ->delete(route('admin.carriers.destroy', $carrier));

    $response->assertRedirect();

    $this->assertDatabaseMissing('carriers', [
        'id' => $carrier->id,
    ]);
});
