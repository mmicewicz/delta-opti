<?php

namespace App\Actions\Places;

use App\Data\PlaceData;
use App\Models\Place;
use Illuminate\Support\Facades\DB;

class CreatePlace
{
    /**
     * Create a new place. A new default place takes the role over from
     * the previous one, as only one place can be the default.
     */
    public function handle(PlaceData $data): Place
    {
        return DB::transaction(function () use ($data): Place {
            if ($data->isDefault) {
                Place::query()->where('is_default', true)->update(['is_default' => false]);
            }

            return Place::create([
                'name' => $data->name,
                'address' => $data->address,
                'city' => $data->city,
                'postal_code' => $data->postalCode,
                'country' => $data->country,
                'phone' => $data->phone,
                'email' => $data->email,
                'is_default' => $data->isDefault,
            ]);
        });
    }
}
