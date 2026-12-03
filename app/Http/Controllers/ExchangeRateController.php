<?php

namespace App\Http\Controllers;

use App\Queries\ExchangeRates\ListNbpExchangeRates;
use Illuminate\Http\JsonResponse;

class ExchangeRateController extends Controller
{
    /**
     * Return the latest NBP exchange rates, used by the product form to
     * calculate prices in other currencies.
     */
    public function __invoke(ListNbpExchangeRates $listNbpExchangeRates): JsonResponse
    {
        $exchangeRates = $listNbpExchangeRates->handle();

        if ($exchangeRates === null) {
            return response()->json(['message' => __('The NBP exchange rates are unavailable.')], 503);
        }

        return response()->json($exchangeRates);
    }
}
