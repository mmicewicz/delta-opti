<?php

use App\Enums\PurchaseType;
use App\Models\Currency;
use Inertia\Testing\AssertableInertia as Assert;

test('the buyer can switch to shopping as a company', function () {
    Currency::factory()->default()->create();

    $response = $this
        ->from(route('home'))
        ->post(route('purchase-type.update'), ['type' => 'company']);

    $response->assertRedirect(route('home'))->assertSessionHas(PurchaseType::SESSION_KEY, 'company');
    $this->get(route('home'))->assertInertia(fn (Assert $page) => $page->where('shop.purchaseType', 'company'));
});

test('the purchase type must be private or company', function () {
    $response = $this->post(route('purchase-type.update'), ['type' => 'reseller']);

    $response->assertSessionHasErrors('type')->assertSessionMissing(PurchaseType::SESSION_KEY);
});
