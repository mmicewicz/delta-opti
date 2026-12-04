<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Queries\Currencies\FindShopCurrency;
use App\Queries\Products\ListShopProducts;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends Controller
{
    /**
     * Display the shop home page: three promoted products for the slider
     * and the eight newest products, optionally from one category.
     */
    public function __invoke(Request $request, FindShopCurrency $findShopCurrency, ListShopProducts $listShopProducts): Response
    {
        $currencyId = $findShopCurrency->handle($request->session())['id'] ?? null;

        $category = $request->filled('category')
            ? Category::query()
                ->where('is_active', true)
                ->where('slug', $request->string('category')->toString())
                ->first()
            : null;

        return Inertia::render('shop/Home', [
            'promotions' => $listShopProducts->handle($currencyId, limit: 3, promotionsOnly: true),
            'products' => $listShopProducts->handle($currencyId, limit: 8, categoryId: $category?->id),
            'category' => $category === null ? null : [
                'name' => $category->name,
                'slug' => $category->slug,
            ],
        ]);
    }
}
