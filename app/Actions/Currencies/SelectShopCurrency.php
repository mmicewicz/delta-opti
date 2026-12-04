<?php

namespace App\Actions\Currencies;

use App\Models\Cart;
use App\Queries\Currencies\FindShopCurrency;
use Illuminate\Contracts\Session\Session;

class SelectShopCurrency
{
    /**
     * Remember the currency the buyer wants to see prices in and switch
     * their cart to it. Cart items keep no prices, so the cart is simply
     * priced in the new currency from now on. The request has already
     * checked that the currency is active.
     */
    public function handle(Session $session, int $currencyId): void
    {
        $session->put(FindShopCurrency::SESSION_KEY, $currencyId);

        Cart::query()
            ->where('session_id', $session->getId())
            ->update(['currency_id' => $currencyId]);
    }
}
