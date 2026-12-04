<?php

namespace App\Http\Controllers\Shop;

use App\Actions\Currencies\SelectShopCurrency;
use App\Http\Controllers\Controller;
use App\Http\Requests\Shop\SelectCurrencyRequest;
use App\Models\Currency;
use Illuminate\Http\RedirectResponse;

class CurrencyController extends Controller
{
    /**
     * Switch the currency the buyer sees prices in.
     */
    public function __invoke(SelectCurrencyRequest $request, SelectShopCurrency $selectShopCurrency): RedirectResponse
    {
        $selectShopCurrency->handle(
            $request->session(),
            Currency::query()->findOrFail($request->integer('currency_id')),
        );

        return back();
    }
}
