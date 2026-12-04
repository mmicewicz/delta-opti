<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Queries\Currencies\FindShopCurrency;
use App\Queries\Products\ShowShopProduct;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ProductController extends Controller
{
    /**
     * Display the product page with its price in the buyer's currency. A
     * product lives under its default category, which must be active.
     */
    public function show(Request $request, Category $category, Product $product, FindShopCurrency $findShopCurrency, ShowShopProduct $showShopProduct): Response
    {
        abort_unless($category->is_active && $product->default_category_id === $category->id, 404);

        $currencyId = $findShopCurrency->handle($request->session())['id'] ?? null;

        return Inertia::render('shop/products/Show', [
            'product' => $showShopProduct->handle($product, $currencyId),
        ]);
    }
}
