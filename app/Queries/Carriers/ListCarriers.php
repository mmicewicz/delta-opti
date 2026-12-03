<?php

namespace App\Queries\Carriers;

use App\Models\Carrier;
use Illuminate\Support\Collection;

class ListCarriers
{
    /**
     * Get all carriers ordered by name, shaped for the admin listing.
     *
     * @return Collection<int, array{id: int, name: string, logoUrl: string, isActive: bool}>
     */
    public function handle(): Collection
    {
        return Carrier::query()
            ->orderBy('name')
            ->get()
            ->map(fn (Carrier $carrier): array => [
                'id' => $carrier->id,
                'name' => $carrier->name,
                'logoUrl' => $carrier->logo_url,
                'isActive' => $carrier->is_active,
            ]);
    }
}
