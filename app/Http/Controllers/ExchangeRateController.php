<?php

namespace App\Http\Controllers;

use App\Services\NbpExchangeRateService;
use Illuminate\Http\JsonResponse;

class ExchangeRateController extends Controller
{
    /**
     * Return the latest NBP exchange rates, used by the product form to
     * calculate prices in other currencies.
     */
    public function __invoke(NbpExchangeRateService $nbpExchangeRateService): JsonResponse
    {
        $exchangeRates = $nbpExchangeRateService->latestRates();

        if ($exchangeRates === null) {
            return response()->json(['message' => __('The NBP exchange rates are unavailable.')], 503);
        }

        return response()->json($exchangeRates);
    }
}
