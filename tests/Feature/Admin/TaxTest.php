<?php

use App\Models\Tax;
use App\Models\User;

test('the taxes index page can be rendered', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->get(route('admin.taxes.index'));

    $response->assertOk();
});

test('guests cannot access taxes', function () {
    $response = $this->get(route('admin.taxes.index'));

    $response->assertRedirect(route('login'));
});

test('unverified users cannot access taxes', function () {
    $user = User::factory()->unverified()->create();

    $response = $this
        ->actingAs($user)
        ->get(route('admin.taxes.index'));

    $response->assertRedirect(route('verification.notice'));
});

test('taxes can be created', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->post(route('admin.taxes.store'), [
            'name' => '23%',
            'rate' => 23,
        ]);

    $response->assertRedirect();

    $this->assertDatabaseHas('taxes', [
        'name' => '23%',
        'rate' => 23,
    ]);
});

test('creating a tax requires a name and a rate', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->post(route('admin.taxes.store'), []);

    $response->assertSessionHasErrors(['name', 'rate']);
});

test('tax rates must be between 0 and 100', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->post(route('admin.taxes.store'), [
            'name' => 'Invalid',
            'rate' => 101,
        ]);

    $response->assertSessionHasErrors('rate');
});

test('tax rates must be unique', function () {
    $user = User::factory()->create();
    Tax::factory()->create(['rate' => 23]);

    $response = $this
        ->actingAs($user)
        ->post(route('admin.taxes.store'), [
            'name' => '23%',
            'rate' => 23,
        ]);

    $response->assertSessionHasErrors('rate');
});

test('taxes can be updated', function () {
    $user = User::factory()->create();
    $tax = Tax::factory()->create(['name' => '5%', 'rate' => 5]);

    $response = $this
        ->actingAs($user)
        ->patch(route('admin.taxes.update', $tax), [
            'name' => '8%',
            'rate' => 8,
        ]);

    $response->assertRedirect();

    $this->assertDatabaseHas('taxes', [
        'id' => $tax->id,
        'name' => '8%',
        'rate' => 8,
    ]);
});

test('a tax rate unique rule ignores its own record when updating', function () {
    $user = User::factory()->create();
    $tax = Tax::factory()->create(['rate' => 8]);

    $response = $this
        ->actingAs($user)
        ->patch(route('admin.taxes.update', $tax), [
            'name' => $tax->name,
            'rate' => 8,
        ]);

    $response->assertSessionDoesntHaveErrors('rate');
});

test('taxes can be deleted', function () {
    $user = User::factory()->create();
    $tax = Tax::factory()->create();

    $response = $this
        ->actingAs($user)
        ->delete(route('admin.taxes.destroy', $tax));

    $response->assertRedirect();

    $this->assertDatabaseMissing('taxes', [
        'id' => $tax->id,
    ]);
});
