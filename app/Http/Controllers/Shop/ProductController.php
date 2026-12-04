<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Queries\Products\ShowShopProduct;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ProductController extends Controller
{
    /**
     * Display the product page. A product lives under its default
     * category, which must be active.
     */
    public function show(Request $request, Category $category, Product $product, ShowShopProduct $showShopProduct): Response
    {
        abort_unless($category->is_active && $product->default_category_id === $category->id, 404);

        return Inertia::render('shop/products/Show', [
            'product' => $showShopProduct->handle($product, $request->session()->getId()),
        ]);
    }
}
