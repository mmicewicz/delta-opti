<?php

namespace App\Http\Controllers\Shop;

use App\Actions\Orders\PlaceOrder;
use App\Actions\Orders\RememberPlacedOrder;
use App\Http\Controllers\Controller;
use App\Http\Requests\Shop\PlaceOrderRequest;
use App\Queries\Carriers\ListActiveCarriers;
use App\Queries\Carts\FindShopCart;
use App\Queries\Carts\ShowShopCart;
use App\Queries\Orders\FindPlacedOrderNumber;
use App\Queries\PaymentMethods\ListActivePaymentMethods;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CheckoutController extends Controller
{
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
    public function store(
        PlaceOrderRequest $request,
        FindShopCart $findShopCart,
        PlaceOrder $placeOrder,
        RememberPlacedOrder $rememberPlacedOrder,
    ): RedirectResponse {
        $cart = $findShopCart->handle($request->session()->getId());

        if ($cart === null) {
            return to_route('cart.show');
        }

        $order = $placeOrder->handle($cart, $request->toData());

        $rememberPlacedOrder->handle($request->session(), $order);

        return to_route('checkout.thank-you');
    }

    /**
     * Display the thank-you page with the number of the order the buyer
     * placed; without one there is nothing to thank for.
     */
    public function thankYou(Request $request, FindPlacedOrderNumber $findPlacedOrderNumber): Response|RedirectResponse
    {
        $orderNumber = $findPlacedOrderNumber->handle($request->session());

        if ($orderNumber === null) {
            return to_route('home');
        }

        return Inertia::render('shop/ThankYou', [
            'orderNumber' => $orderNumber,
        ]);
    }
}
