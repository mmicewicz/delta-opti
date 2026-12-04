<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Http\Requests\Shop\SearchProductsRequest;
use App\Queries\Products\SearchShopProducts;
use Inertia\Inertia;
use Inertia\Response;

class SearchController extends Controller
{
    /**
     * Display the products for sale whose name or SKU contains the searched
     * phrase; without a phrase there is nothing to look for.
     */
    public function __invoke(SearchProductsRequest $request, SearchShopProducts $searchShopProducts): Response
    {
        $phrase = $request->phrase();

        return Inertia::render('shop/Search', [
            'search' => $phrase,
            'products' => $phrase !== '' ? $searchShopProducts->handle($phrase) : null,
        ]);
    }
}
