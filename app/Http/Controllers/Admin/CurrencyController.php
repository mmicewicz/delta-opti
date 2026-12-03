<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Currencies\CreateCurrency;
use App\Actions\Currencies\DeleteCurrency;
use App\Actions\Currencies\UpdateCurrency;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Currencies\SaveCurrencyRequest;
use App\Models\Currency;
use App\Queries\Currencies\ListCurrencies;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class CurrencyController extends Controller
{
    /**
     * Display a listing of the currencies.
     */
    public function index(ListCurrencies $listCurrencies): Response
    {
        return Inertia::render('admin/currencies/Index', [
            'currencies' => $listCurrencies->handle(),
        ]);
    }

    /**
     * Store a newly created currency.
     */
    public function store(SaveCurrencyRequest $request, CreateCurrency $createCurrency): RedirectResponse
    {
        $createCurrency->handle($request->toData());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Currency created.')]);

        return back();
    }

    /**
     * Update the specified currency.
     */
    public function update(SaveCurrencyRequest $request, Currency $currency, UpdateCurrency $updateCurrency): RedirectResponse
    {
        $updateCurrency->handle($currency, $request->toData());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Currency updated.')]);

        return back();
    }

    /**
     * Remove the specified currency.
     */
    public function destroy(Currency $currency, DeleteCurrency $deleteCurrency): RedirectResponse
    {
        $deleteCurrency->handle($currency);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Currency deleted.')]);

        return back();
    }
}
