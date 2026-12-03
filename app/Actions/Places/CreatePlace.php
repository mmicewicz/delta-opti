<?php

namespace App\Actions\Places;

use App\Data\PlaceData;
use App\Models\Place;

class CreatePlace
{
    /**
     * Create a new place.
     */
    public function handle(PlaceData $data): Place
    {
        return Place::create([
            'name' => $data->name,
            'address' => $data->address,
            'city' => $data->city,
            'postal_code' => $data->postalCode,
            'country' => $data->country,
            'phone' => $data->phone,
            'email' => $data->email,
        ]);
    }
}
