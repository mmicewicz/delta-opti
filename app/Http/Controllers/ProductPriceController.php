<?php

namespace App\Http\Controllers;

use App\Models\Currency;
use App\Models\Product;
use App\Queries\ProductPrices\ListProductPriceHistory;
use Illuminate\Http\JsonResponse;

class ProductPriceController extends Controller
{
    /**
     * Return one page of the product's price history in the currency, as
     * JSON, so the product dialog can page through it without closing.
     */
    public function index(Product $product, Currency $currency, ListProductPriceHistory $listProductPriceHistory): JsonResponse
    {
        return response()->json($listProductPriceHistory->handle($product, $currency));
    }
}
