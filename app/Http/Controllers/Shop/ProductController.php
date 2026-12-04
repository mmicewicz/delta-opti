<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Queries\Currencies\FindShopCurrency;
use App\Queries\Products\ShowShopProduct;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ProductController extends Controller
{
    /**
     * Display the product page with its price in the buyer's currency.
     */
    public function show(Request $request, Product $product, FindShopCurrency $findShopCurrency, ShowShopProduct $showShopProduct): Response
    {
        $currencyId = $findShopCurrency->handle($request->session())['id'] ?? null;

        return Inertia::render('shop/products/Show', [
            'product' => $showShopProduct->handle($product, $currencyId),
        ]);
    }
}
