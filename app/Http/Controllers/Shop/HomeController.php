<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Queries\Currencies\FindShopCurrency;
use App\Queries\Products\ListShopProducts;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends Controller
{
    /**
     * Display the shop home page: three promoted products for the slider
     * and the eight newest products.
     */
    public function __invoke(Request $request, FindShopCurrency $findShopCurrency, ListShopProducts $listShopProducts): Response
    {
        $currencyId = $findShopCurrency->handle($request->session())['id'] ?? null;

        return Inertia::render('shop/Home', [
            'promotions' => $listShopProducts->handle($currencyId, limit: 3, promotionsOnly: true),
            'products' => $listShopProducts->handle($currencyId, limit: 8),
        ]);
    }
}
