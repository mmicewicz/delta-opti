<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Taxes\CreateTax;
use App\Actions\Taxes\DeleteTax;
use App\Actions\Taxes\UpdateTax;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Taxes\SaveTaxRequest;
use App\Models\Tax;
use App\Queries\Taxes\ListTaxes;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class TaxController extends Controller
{
    /**
     * Display a listing of the taxes.
     */
    public function index(ListTaxes $listTaxes): Response
    {
        return Inertia::render('admin/taxes/Index', [
            'taxes' => $listTaxes->handle(),
        ]);
    }

    /**
     * Store a newly created tax.
     */
    public function store(SaveTaxRequest $request, CreateTax $createTax): RedirectResponse
    {
        $createTax->handle($request->toData());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Tax created.')]);

        return back();
    }

    /**
     * Update the specified tax.
     */
    public function update(SaveTaxRequest $request, Tax $tax, UpdateTax $updateTax): RedirectResponse
    {
        $updateTax->handle($tax, $request->toData());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Tax updated.')]);

        return back();
    }

    /**
     * Remove the specified tax.
     */
    public function destroy(Tax $tax, DeleteTax $deleteTax): RedirectResponse
    {
        $deleteTax->handle($tax);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Tax deleted.')]);

        return back();
    }
}
