<?php

namespace App\Http\Controllers\Shop;

use App\Helpers\OrderNumber;
use App\Http\Controllers\Controller;
use App\Models\Carrier;
use App\Models\Cart;
use App\Models\PaymentMethod;
use App\Queries\Carts\ShowShopCart;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CheckoutController extends Controller
{
    /**
     * The session key holding the number of the order the buyer placed
     * last, shown on the thank-you page.
     */
    public const string PLACED_ORDER_SESSION_KEY = 'shop_placed_order_number';

    /**
     * Display the checkout: the buyer's details, then the delivery and the
     * payment, chosen from the active carriers and payment methods. An
     * empty cart has nothing to check out.
     */
    public function create(Request $request, ShowShopCart $showShopCart): Response|RedirectResponse
    {
        $items = $showShopCart->handle($request->session()->getId());

        if ($items->isEmpty()) {
            return to_route('cart.show');
        }

        return Inertia::render('shop/Checkout', [
            'items' => $items,
            'carriers' => Carrier::query()
                ->where('is_active', true)
                ->orderBy('name')
                ->get()
                ->map(fn (Carrier $carrier): array => [
                    'id' => $carrier->id,
                    'name' => $carrier->name,
                    'logoUrl' => $carrier->logo_url,
                ]),
            'paymentMethods' => PaymentMethod::query()
                ->where('is_active', true)
                ->orderBy('name')
                ->get()
                ->map(fn (PaymentMethod $paymentMethod): array => [
                    'id' => $paymentMethod->id,
                    'name' => $paymentMethod->name,
                    'logoUrl' => $paymentMethod->logo_url,
                ]),
        ]);
    }

    /**
     * Place the order from the buyer's cart and show the thank-you page.
     * For now only the number the order will get is remembered; saving the
     * order, its validation and the stock decrease come with the order
     * action.
     */
    public function store(Request $request): RedirectResponse
    {
        $cart = Cart::query()
            ->where('session_id', $request->session()->getId())
            ->whereHas('items')
            ->first();

        if ($cart === null) {
            return to_route('cart.show');
        }

        $request->session()->put(self::PLACED_ORDER_SESSION_KEY, OrderNumber::forOrderFromCart($cart));

        return to_route('checkout.thank-you');
    }

    /**
     * Display the thank-you page with the number of the order the buyer
     * placed; without one there is nothing to thank for.
     */
    public function thankYou(Request $request): Response|RedirectResponse
    {
        $orderNumber = $request->session()->get(self::PLACED_ORDER_SESSION_KEY);

        if (! is_string($orderNumber)) {
            return to_route('home');
        }

        return Inertia::render('shop/ThankYou', [
            'orderNumber' => $orderNumber,
        ]);
    }
}
