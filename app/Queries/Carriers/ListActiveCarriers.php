<?php

namespace App\Queries\Carriers;

use App\Enums\CacheKey;
use App\Models\Carrier;
use Illuminate\Support\Collection;

class ListActiveCarriers
{
    /**
     * Get the carriers a buyer can choose at checkout, ordered by name.
     *
     * @return Collection<int, array{id: int, name: string, logoUrl: string}>
     */
    public function handle(): Collection
    {
        return collect(CacheKey::ActiveCarriers->remember(fn (): array => Carrier::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get()
            ->map(fn (Carrier $carrier): array => [
                'id' => $carrier->id,
                'name' => $carrier->name,
                'logoUrl' => $carrier->logo_url,
            ])
            ->all()));
    }
}
