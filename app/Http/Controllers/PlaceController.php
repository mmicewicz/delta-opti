<?php

namespace App\Http\Controllers;

use App\Actions\Places\CreatePlace;
use App\Actions\Places\DeletePlace;
use App\Actions\Places\UpdatePlace;
use App\Http\Requests\Places\SavePlaceRequest;
use App\Models\Place;
use App\Queries\Places\ListPlaces;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class PlaceController extends Controller
{
    /**
     * Display a listing of the places.
     */
    public function index(ListPlaces $listPlaces): Response
    {
        return Inertia::render('admin/places/Index', [
            'places' => $listPlaces->handle(),
        ]);
    }

    /**
     * Store a newly created place.
     */
    public function store(SavePlaceRequest $request, CreatePlace $createPlace): RedirectResponse
    {
        $createPlace->handle($request->toData());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Place created.')]);

        return back();
    }

    /**
     * Update the specified place.
     */
    public function update(SavePlaceRequest $request, Place $place, UpdatePlace $updatePlace): RedirectResponse
    {
        $updatePlace->handle($place, $request->toData());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Place updated.')]);

        return back();
    }

    /**
     * Remove the specified place.
     */
    public function destroy(Place $place, DeletePlace $deletePlace): RedirectResponse
    {
        $deletePlace->handle($place);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Place deleted.')]);

        return back();
    }
}
