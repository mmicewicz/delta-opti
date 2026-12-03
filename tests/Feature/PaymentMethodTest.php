<?php

use App\Models\PaymentMethod;
use App\Models\User;

test('the payment methods index page can be rendered', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->get(route('admin.payment-methods.index'));

    $response->assertOk();
});

test('guests cannot access payment methods', function () {
    $response = $this->get(route('admin.payment-methods.index'));

    $response->assertRedirect(route('login'));
});

test('unverified users cannot access payment methods', function () {
    $user = User::factory()->unverified()->create();

    $response = $this
        ->actingAs($user)
        ->get(route('admin.payment-methods.index'));

    $response->assertRedirect(route('verification.notice'));
});

test('payment methods can be created', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->post(route('admin.payment-methods.store'), [
            'name' => 'Przelewy24',
            'logo_url' => 'https://example.com/przelewy24.svg',
            'is_active' => 'on',
        ]);

    $response->assertRedirect();

    $this->assertDatabaseHas('payment_methods', [
        'name' => 'Przelewy24',
        'logo_url' => 'https://example.com/przelewy24.svg',
        'is_active' => true,
    ]);
});

test('payment methods default to inactive when the active checkbox is omitted', function () {
    $user = User::factory()->create();

    $this
        ->actingAs($user)
        ->post(route('admin.payment-methods.store'), [
            'name' => 'Przelewy24',
            'logo_url' => 'https://example.com/przelewy24.svg',
        ]);

    $this->assertDatabaseHas('payment_methods', [
        'name' => 'Przelewy24',
        'is_active' => false,
    ]);
});

test('creating a payment method requires a name and a logo url', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->post(route('admin.payment-methods.store'), []);

    $response->assertSessionHasErrors(['name', 'logo_url']);
});

test('payment method logo urls must be valid http urls', function (string $logoUrl) {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->post(route('admin.payment-methods.store'), [
            'name' => 'Przelewy24',
            'logo_url' => $logoUrl,
        ]);

    $response->assertSessionHasErrors('logo_url');
})->with(['not-a-url', 'javascript:alert(1)', 'ftp://example.com/logo.png']);

test('payment method names must be unique', function () {
    $user = User::factory()->create();
    PaymentMethod::factory()->create(['name' => 'PayU']);

    $response = $this
        ->actingAs($user)
        ->post(route('admin.payment-methods.store'), [
            'name' => 'PayU',
            'logo_url' => 'https://example.com/payu.svg',
        ]);

    $response->assertSessionHasErrors('name');
});

test('payment methods can be updated', function () {
    $user = User::factory()->create();
    $paymentMethod = PaymentMethod::factory()->create(['name' => 'PayU']);

    $response = $this
        ->actingAs($user)
        ->patch(route('admin.payment-methods.update', $paymentMethod), [
            'name' => 'PayU Updated',
            'logo_url' => 'https://example.com/payu-new.svg',
        ]);

    $response->assertRedirect();

    $this->assertDatabaseHas('payment_methods', [
        'id' => $paymentMethod->id,
        'name' => 'PayU Updated',
        'logo_url' => 'https://example.com/payu-new.svg',
        'is_active' => false,
    ]);
});

test('a payment method name unique rule ignores its own record when updating', function () {
    $user = User::factory()->create();
    $paymentMethod = PaymentMethod::factory()->create(['name' => 'PayU']);

    $response = $this
        ->actingAs($user)
        ->patch(route('admin.payment-methods.update', $paymentMethod), [
            'name' => 'PayU',
            'logo_url' => $paymentMethod->logo_url,
        ]);

    $response->assertSessionDoesntHaveErrors('name');
});

test('payment methods can be deleted', function () {
    $user = User::factory()->create();
    $paymentMethod = PaymentMethod::factory()->create();

    $response = $this
        ->actingAs($user)
        ->delete(route('admin.payment-methods.destroy', $paymentMethod));

    $response->assertRedirect();

    $this->assertDatabaseMissing('payment_methods', [
        'id' => $paymentMethod->id,
    ]);
});
