<?php

namespace App\Http\Controllers\Shop;

use App\Actions\Orders\PlaceOrder;
use App\Http\Controllers\Controller;
use App\Http\Requests\Shop\PlaceOrderRequest;
use App\Queries\Carriers\ListActiveCarriers;
use App\Queries\Carts\FindShopCart;
use App\Queries\Carts\ShowShopCart;
use App\Queries\PaymentMethods\ListActivePaymentMethods;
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
    public function create(
        Request $request,
        ShowShopCart $showShopCart,
        ListActiveCarriers $listActiveCarriers,
        ListActivePaymentMethods $listActivePaymentMethods,
    ): Response|RedirectResponse {
        $items = $showShopCart->handle($request->session()->getId());

        if ($items->isEmpty()) {
            return to_route('cart.show');
        }

        return Inertia::render('shop/Checkout', [
            'items' => $items,
            'carriers' => $listActiveCarriers->handle(),
            'paymentMethods' => $listActivePaymentMethods->handle(),
        ]);
    }

    /**
     * Pay for the buyer's cart, make the order from it and show the
     * thank-you page. The session gets a new id, so the paid cart stays
     * with the order and the buyer's next product starts a new cart.
     */
    public function store(PlaceOrderRequest $request, FindShopCart $findShopCart, PlaceOrder $placeOrder): RedirectResponse
    {
        $cart = $findShopCart->handle($request->session()->getId());

        if ($cart === null) {
            return to_route('cart.show');
        }

        $order = $placeOrder->handle($cart, $request->toData());

        $request->session()->regenerate();
        $request->session()->put(self::PLACED_ORDER_SESSION_KEY, $order->number);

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
