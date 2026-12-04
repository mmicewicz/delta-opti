<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Queries\Products\ListShopProducts;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends Controller
{
    /**
     * Display the shop home page: three promoted products for the slider
     * and the eight newest products.
     */
    public function __invoke(ListShopProducts $listShopProducts): Response
    {
        return Inertia::render('shop/Home', [
            'promotions' => $listShopProducts->handle(limit: 3, promotionsOnly: true),
            'products' => $listShopProducts->handle(limit: 8),
        ]);
    }
}
