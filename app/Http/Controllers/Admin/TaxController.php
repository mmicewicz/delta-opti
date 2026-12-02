<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Taxes\SaveTaxRequest;
use App\Models\Tax;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class TaxController extends Controller
{
    /**
     * Display a listing of the taxes.
     */
    public function index(): Response
    {
        return Inertia::render('admin/taxes/Index', [
            'taxes' => Tax::query()
                ->orderBy('rate')
                ->get(['id', 'name', 'rate']),
        ]);
    }

    /**
     * Store a newly created tax.
     */
    public function store(SaveTaxRequest $request): RedirectResponse
    {
        Tax::create($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Tax created.')]);

        return back();
    }

    /**
     * Update the specified tax.
     */
    public function update(SaveTaxRequest $request, Tax $tax): RedirectResponse
    {
        $tax->update($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Tax updated.')]);

        return back();
    }

    /**
     * Remove the specified tax.
     */
    public function destroy(Tax $tax): RedirectResponse
    {
        $tax->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Tax deleted.')]);

        return back();
    }
}
