<?php

namespace App\Actions\Places;

use App\Data\PlaceData;
use App\Models\Place;
use Illuminate\Support\Facades\DB;

class UpdatePlace
{
    /**
     * Update the given place. A place made the default takes the role over
     * from the previous one, as only one place can be the default.
     */
    public function handle(Place $place, PlaceData $data): Place
    {
        return DB::transaction(function () use ($place, $data): Place {
            if ($data->isDefault) {
                Place::query()
                    ->whereKeyNot($place->getKey())
                    ->where('is_default', true)
                    ->update(['is_default' => false]);
            }

            $place->update([
                'name' => $data->name,
                'address' => $data->address,
                'city' => $data->city,
                'postal_code' => $data->postalCode,
                'country' => $data->country,
                'phone' => $data->phone,
                'email' => $data->email,
                'is_default' => $data->isDefault,
            ]);

            return $place;
        });
    }
}
