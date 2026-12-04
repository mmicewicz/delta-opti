<?php

use App\Http\Controllers\Shop\CheckoutController;
use App\Models\Carrier;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Currency;
use App\Models\PaymentMethod;
use App\Models\ProductPrice;
use App\Models\ProductStock;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * Create a cart for a new session with one product in stock and return
 * the session id and the cart item.
 *
 * @return array{0: string, 1: CartItem}
 */
function cartWithProduct(int $quantity = 1, int $inStock = 5): array
{
    $sessionId = Str::random(40);
    $currency = Currency::factory()->default()->create();
    $cart = Cart::factory()->create(['session_id' => $sessionId, 'currency_id' => $currency->id]);
    $price = ProductPrice::factory()->create(['currency_id' => $currency->id]);
    ProductStock::factory()->create(['product_id' => $price->product_id, 'quantity' => $inStock]);
    $item = CartItem::factory()->for($cart)->create(['product_id' => $price->product_id, 'quantity' => $quantity]);

    return [$sessionId, $item];
}

test('the cart page lists the products in the buyer\'s cart with their stock', function () {
    [$sessionId, $item] = cartWithProduct(quantity: 2, inStock: 7);

    $response = $this->withCookie(config('session.cookie'), $sessionId)->get(route('cart.show'));

    $response->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('shop/Cart')
        ->has('items', 1)
        ->where('items.0.id', $item->product_id)
        ->where('items.0.quantity', 2)
        ->where('items.0.stock', 7)
        ->has('items.0.prices', 1));
});

test('the cart page is empty without a cart', function () {
    Currency::factory()->default()->create();

    $this->get(route('cart.show'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('shop/Cart')->has('items', 0));
});

test('the buyer can change the quantity of a product in the cart', function () {
    [$sessionId, $item] = cartWithProduct(quantity: 1, inStock: 5);

    $this->withCookie(config('session.cookie'), $sessionId)
        ->patch(route('cart.items.update', $item->product_id), ['quantity' => 4])
        ->assertRedirect(route('cart.show'))
        ->assertSessionHasNoErrors();

    expect($item->refresh()->quantity)->toBe(4);
});

test('the cart quantity cannot exceed the stock or drop below one', function (int $quantity) {
    [$sessionId, $item] = cartWithProduct(quantity: 2, inStock: 5);

    $this->withCookie(config('session.cookie'), $sessionId)
        ->patch(route('cart.items.update', $item->product_id), ['quantity' => $quantity])
        ->assertSessionHasErrors('quantity');

    expect($item->refresh()->quantity)->toBe(2);
})->with([0, 6]);

test('the buyer can remove a product from the cart', function () {
    [$sessionId, $item] = cartWithProduct();

    $this->withCookie(config('session.cookie'), $sessionId)
        ->delete(route('cart.items.destroy', $item->product_id))
        ->assertRedirect(route('cart.show'));

    $this->assertModelMissing($item);
});

test('the buyer cannot change another session\'s cart', function () {
    [, $item] = cartWithProduct(quantity: 1);

    $this->patch(route('cart.items.update', $item->product_id), ['quantity' => 2])->assertNotFound();
    $this->delete(route('cart.items.destroy', $item->product_id))->assertNotFound();

    expect($item->refresh()->quantity)->toBe(1);
});

test('the checkout offers only the active carriers and payment methods', function () {
    [$sessionId] = cartWithProduct();
    $carrier = Carrier::factory()->create();
    Carrier::factory()->inactive()->create();
    $paymentMethod = PaymentMethod::factory()->create();
    PaymentMethod::factory()->inactive()->create();

    $response = $this->withCookie(config('session.cookie'), $sessionId)->get(route('checkout.create'));

    $response->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('shop/Checkout')
        ->has('items', 1)
        ->has('carriers', 1)
        ->where('carriers.0.id', $carrier->id)
        ->has('paymentMethods', 1)
        ->where('paymentMethods.0.id', $paymentMethod->id));
});

test('an empty cart cannot be checked out', function () {
    Currency::factory()->default()->create();

    $this->get(route('checkout.create'))->assertRedirect(route('cart.show'));
    $this->post(route('checkout.store'))->assertRedirect(route('cart.show'));
});

test('placing the order shows the thank-you page with the order number', function () {
    [$sessionId, $item] = cartWithProduct();
    $orderNumber = str_replace('CART/', 'ORD/', $item->cart->number);

    $this->withCookie(config('session.cookie'), $sessionId)
        ->post(route('checkout.store'))
        ->assertRedirect(route('checkout.thank-you'))
        ->assertSessionHas(CheckoutController::PLACED_ORDER_SESSION_KEY, $orderNumber);

    $this->withSession([CheckoutController::PLACED_ORDER_SESSION_KEY => $orderNumber])
        ->get(route('checkout.thank-you'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('shop/ThankYou')
            ->where('orderNumber', $orderNumber));
});

test('the thank-you page needs a placed order', function () {
    $this->get(route('checkout.thank-you'))->assertRedirect(route('home'));
});
