<?php

namespace App\Http\Controllers\Shop;

use App\Enums\ProductHighlight;
use App\Http\Controllers\Controller;
use App\Queries\Products\ListShopProducts;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends Controller
{
    /**
     * Display the shop home page: the products marked for the slider, then
     * the promoted products and the products marked for the home page.
     */
    public function __invoke(ListShopProducts $listShopProducts): Response
    {
        return Inertia::render('shop/Home', [
            'slides' => $listShopProducts->handle(limit: 5, highlight: ProductHighlight::Slider),
            'promotions' => $listShopProducts->handle(limit: 4, highlight: ProductHighlight::Promotion),
            'products' => $listShopProducts->handle(limit: 8, highlight: ProductHighlight::HomePage),
        ]);
    }
}
