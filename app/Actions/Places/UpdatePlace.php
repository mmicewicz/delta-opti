<?php

namespace App\Actions\Places;

use App\Data\PlaceData;
use App\Models\Place;

class UpdatePlace
{
    /**
     * Update the given place.
     */
    public function handle(Place $place, PlaceData $data): Place
    {
        $place->update([
            'name' => $data->name,
            'address' => $data->address,
            'city' => $data->city,
            'postal_code' => $data->postalCode,
            'country' => $data->country,
            'phone' => $data->phone,
            'email' => $data->email,
        ]);

        return $place;
    }
}
