<?php

namespace App\Queries\Currencies;

use App\Models\Currency;
use Illuminate\Support\Collection;

class ListCurrencies
{
    /**
     * Get all currencies ordered by code, shaped for the admin listing.
     *
     * @return Collection<int, array{id: int, code: string, name: string, symbol: string, isActive: bool, isDefault: bool}>
     */
    public function handle(): Collection
    {
        return Currency::query()
            ->orderBy('code')
            ->get()
            ->map(fn (Currency $currency): array => [
                'id' => $currency->id,
                'code' => $currency->code,
                'name' => $currency->name,
                'symbol' => $currency->symbol,
                'isActive' => $currency->is_active,
                'isDefault' => $currency->is_default,
            ]);
    }
}
