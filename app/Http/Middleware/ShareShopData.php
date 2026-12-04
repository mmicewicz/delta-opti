<?php

namespace App\Http\Middleware;

use App\Enums\PurchaseType;
use App\Queries\Carts\CountCartItems;
use App\Queries\Categories\ListShopCategories;
use App\Queries\Currencies\FindShopCurrency;
use App\Queries\Currencies\ListActiveCurrencies;
use Closure;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

class ShareShopData
{
    public function __construct(
        private readonly ListShopCategories $listShopCategories,
        private readonly ListActiveCurrencies $listActiveCurrencies,
        private readonly FindShopCurrency $findShopCurrency,
        private readonly CountCartItems $countCartItems,
    ) {}

    /**
     * Share what the shop layout needs on every shop page: the categories
     * for the navigation, the currencies to choose from, the buyer's
     * currency and purchase type, and the number of units in their cart.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        Inertia::share('shop', fn (): array => [
            'categories' => $this->listShopCategories->handle(),
            'currencies' => $this->listActiveCurrencies->handle(),
            'currency' => $this->findShopCurrency->handle($request->session()),
            'purchaseType' => PurchaseType::fromSession($request->session())->value,
            'cartItemsCount' => $this->countCartItems->handle($request->session()->getId()),
        ]);

        return $next($request);
    }
}
