<?php

namespace App\Queries\Places;

use App\Models\Place;
use Illuminate\Support\Collection;

class ListPlaces
{
    /**
     * Get all places ordered by name, shaped for the admin listing.
     *
     * @return Collection<int, array{id: int, name: string, address: string, city: string, postalCode: string, country: string, phone: string|null, email: string|null, isDefault: bool}>
     */
    public function handle(): Collection
    {
        return Place::query()
            ->orderBy('name')
            ->get()
            ->map(fn (Place $place): array => [
                'id' => $place->id,
                'name' => $place->name,
                'address' => $place->address,
                'city' => $place->city,
                'postalCode' => $place->postal_code,
                'country' => $place->country,
                'phone' => $place->phone,
                'email' => $place->email,
                'isDefault' => $place->is_default,
            ]);
    }
}
