<?php

use App\Enums\OrderStatus;
use App\Http\Controllers\Shop\CheckoutController;
use App\Models\Carrier;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Currency;
use App\Models\Order;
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

/**
 * Get the details a buyer fills in at checkout, with an active carrier
 * and payment method.
 *
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function checkoutDetails(array $overrides = []): array
{
    return [
        'first_name' => 'Anna',
        'last_name' => 'Kowalska',
        'email' => 'anna@example.com',
        'phone' => '123 456 789',
        'shipping_address' => 'Polna 1',
        'shipping_city' => 'Kraków',
        'shipping_postal_code' => '30-001',
        'shipping_country' => 'Poland',
        'billing_is_company' => false,
        'billing_name' => 'Anna Kowalska',
        'billing_company' => null,
        'billing_tax_number' => null,
        'billing_address' => 'Polna 1',
        'billing_city' => 'Kraków',
        'billing_postal_code' => '30-001',
        'billing_country' => 'Poland',
        'carrier_id' => Carrier::factory()->create()->id,
        'payment_method_id' => PaymentMethod::factory()->create()->id,
        ...$overrides,
    ];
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
    $this->post(route('checkout.store'), checkoutDetails())->assertRedirect(route('cart.show'));
});

test('placing the order pays for the cart and makes a paid order from it, without touching the stock yet', function () {
    [$sessionId, $item] = cartWithProduct(quantity: 2, inStock: 5);
    ProductStock::factory()->create(['product_id' => $item->product_id, 'quantity' => 1]);
    $details = checkoutDetails();
    $orderNumber = str_replace('CART/', 'ORD/', $item->cart->number);

    $this->withCookie(config('session.cookie'), $sessionId)
        ->post(route('checkout.store'), $details)
        ->assertRedirect(route('checkout.thank-you'))
        ->assertSessionHas(CheckoutController::PLACED_ORDER_SESSION_KEY, $orderNumber);

    expect($item->cart->refresh()->isPaid())->toBeTrue();
    $order = Order::query()->sole();
    expect($order->number)->toBe($orderNumber)
        ->and($order->status)->toBe(OrderStatus::Paid)
        ->and($order->email)->toBe($details['email'])
        ->and($order->carrier_id)->toBe($details['carrier_id'])
        ->and($order->paid_at)->not->toBeNull()
        ->and($order->fulfilled_at)->toBeNull()
        ->and($order->items()->sole()->only(['product_id', 'quantity']))->toBe(['product_id' => $item->product_id, 'quantity' => 2])
        ->and((int) ProductStock::query()->where('product_id', $item->product_id)->sum('quantity'))->toBe(6);
});

test('an order whose products are each held in a single place is fulfilled from it right away', function () {
    [$sessionId, $item] = cartWithProduct(quantity: 2, inStock: 5);
    $emptyPlace = ProductStock::factory()->create(['product_id' => $item->product_id, 'quantity' => 0]);

    $this->withCookie(config('session.cookie'), $sessionId)
        ->post(route('checkout.store'), checkoutDetails())
        ->assertRedirect(route('checkout.thank-you'));

    $order = Order::query()->sole();
    $stock = ProductStock::query()->where('product_id', $item->product_id)->where('quantity', '>', 0)->sole();
    expect($order->status)->toBe(OrderStatus::Fulfilled)
        ->and($order->fulfilled_at)->not->toBeNull()
        ->and($stock->quantity)->toBe(3)
        ->and($order->items()->sole()->shipments()->sole()->only(['place_id', 'quantity']))->toBe(['place_id' => $stock->place_id, 'quantity' => 2])
        ->and($emptyPlace->refresh()->quantity)->toBe(0);
});

test('the thank-you page shows the number of the placed order', function () {
    $this->withSession([CheckoutController::PLACED_ORDER_SESSION_KEY => 'ORD/2026/12/0007'])
        ->get(route('checkout.thank-you'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('shop/ThankYou')
            ->where('orderNumber', 'ORD/2026/12/0007'));
});

test('an expired cart cannot be paid when its units were reserved by someone else meanwhile', function () {
    [$sessionId, $item] = cartWithProduct(quantity: 2, inStock: 3);
    $item->cart->forceFill(['created_at' => now()->subMinutes(config()->integer('shop.cart_reservation_minutes') + 1)])->saveQuietly();
    CartItem::factory()->for(Cart::factory())->create(['product_id' => $item->product_id, 'quantity' => 2]);

    $this->withCookie(config('session.cookie'), $sessionId)
        ->post(route('checkout.store'), checkoutDetails())
        ->assertSessionHasErrors('cart');

    expect($item->cart->refresh()->isPaid())->toBeFalse();
    $this->assertDatabaseCount('orders', 0);
});

test('placing the order requires the buyer\'s details and an active carrier and payment method', function () {
    [$sessionId] = cartWithProduct();
    $details = checkoutDetails([
        'email' => 'not-an-email',
        'carrier_id' => Carrier::factory()->inactive()->create()->id,
        'payment_method_id' => PaymentMethod::factory()->inactive()->create()->id,
    ]);
    unset($details['first_name']);

    $this->withCookie(config('session.cookie'), $sessionId)
        ->post(route('checkout.store'), $details)
        ->assertSessionHasErrors(['first_name', 'email', 'carrier_id', 'payment_method_id']);

    $this->assertDatabaseCount('orders', 0);
});

test('the thank-you page needs a placed order', function () {
    $this->get(route('checkout.thank-you'))->assertRedirect(route('home'));
});
