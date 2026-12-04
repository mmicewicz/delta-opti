<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Queries\Products\SearchShopProducts;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SearchController extends Controller
{
    /**
     * Display the products for sale whose name or SKU contains the searched
     * phrase; without a phrase there is nothing to look for.
     */
    public function __invoke(Request $request, SearchShopProducts $searchShopProducts): Response
    {
        $search = $request->string('q')->trim()->limit(100, '')->toString();

        return Inertia::render('shop/Search', [
            'search' => $search,
            'products' => $search !== '' ? $searchShopProducts->handle($search) : null,
        ]);
    }
}
