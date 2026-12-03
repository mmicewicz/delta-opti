<?php

namespace App\Http\Controllers;

use App\Actions\Carriers\CreateCarrier;
use App\Actions\Carriers\DeleteCarrier;
use App\Actions\Carriers\UpdateCarrier;
use App\Http\Requests\Carriers\SaveCarrierRequest;
use App\Models\Carrier;
use App\Queries\Carriers\ListCarriers;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class CarrierController extends Controller
{
    /**
     * Display a listing of the carriers.
     */
    public function index(ListCarriers $listCarriers): Response
    {
        return Inertia::render('admin/carriers/Index', [
            'carriers' => $listCarriers->handle(),
        ]);
    }

    /**
     * Store a newly created carrier.
     */
    public function store(SaveCarrierRequest $request, CreateCarrier $createCarrier): RedirectResponse
    {
        $createCarrier->handle($request->toData());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Carrier created.')]);

        return back();
    }

    /**
     * Update the specified carrier.
     */
    public function update(SaveCarrierRequest $request, Carrier $carrier, UpdateCarrier $updateCarrier): RedirectResponse
    {
        $updateCarrier->handle($carrier, $request->toData());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Carrier updated.')]);

        return back();
    }

    /**
     * Remove the specified carrier.
     */
    public function destroy(Carrier $carrier, DeleteCarrier $deleteCarrier): RedirectResponse
    {
        $deleteCarrier->handle($carrier);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Carrier deleted.')]);

        return back();
    }
}
