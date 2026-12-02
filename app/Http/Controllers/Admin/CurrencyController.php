<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Currencies\SaveCurrencyRequest;
use App\Models\Currency;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class CurrencyController extends Controller
{
    /**
     * Display a listing of the currencies.
     */
    public function index(): Response
    {
        return Inertia::render('admin/currencies/Index', [
            'currencies' => Currency::query()
                ->orderBy('code')
                ->get()
                ->map(fn (Currency $currency) => [
                    'id' => $currency->id,
                    'code' => $currency->code,
                    'name' => $currency->name,
                    'symbol' => $currency->symbol,
                    'isActive' => $currency->is_active,
                ]),
        ]);
    }

    /**
     * Store a newly created currency.
     */
    public function store(SaveCurrencyRequest $request): RedirectResponse
    {
        Currency::create([
            ...$request->safe()->except('is_active'),
            'is_active' => $request->boolean('is_active'),
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Currency created.')]);

        return back();
    }

    /**
     * Update the specified currency.
     */
    public function update(SaveCurrencyRequest $request, Currency $currency): RedirectResponse
    {
        $currency->update([
            ...$request->safe()->except('is_active'),
            'is_active' => $request->boolean('is_active'),
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Currency updated.')]);

        return back();
    }

    /**
     * Remove the specified currency.
     */
    public function destroy(Currency $currency): RedirectResponse
    {
        $currency->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Currency deleted.')]);

        return back();
    }
}
