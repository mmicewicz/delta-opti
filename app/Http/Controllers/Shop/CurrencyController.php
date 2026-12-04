<?php

namespace App\Http\Controllers\Shop;

use App\Actions\Currencies\SelectShopCurrency;
use App\Http\Controllers\Controller;
use App\Http\Requests\Shop\SelectCurrencyRequest;
use App\Models\Currency;
use Illuminate\Http\Response;

class CurrencyController extends Controller
{
    /**
     * Remember the currency the buyer sees prices in. The page switches
     * the prices itself, so nothing is sent back.
     */
    public function __invoke(SelectCurrencyRequest $request, SelectShopCurrency $selectShopCurrency): Response
    {
        $selectShopCurrency->handle(
            $request->session(),
            Currency::query()->findOrFail($request->integer('currency_id')),
        );

        return response()->noContent();
    }
}
