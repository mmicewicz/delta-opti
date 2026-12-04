<?php

namespace App\Queries\Currencies;

use App\Enums\CacheKey;
use App\Models\Currency;
use Illuminate\Support\Collection;

class ListActiveCurrencies
{
    /**
     * Get the active currencies products can be priced in, the default
     * currency first. Cached, and read from the cache once per request.
     *
     * @return Collection<int, array{id: int, code: string, name: string, symbol: string, isDefault: bool}>
     */
    public function handle(): Collection
    {
        return collect(CacheKey::ActiveCurrencies->remember(fn (): array => Currency::query()
            ->where('is_active', true)
            ->orderByDesc('is_default')
            ->orderBy('code')
            ->get()
            ->map(fn (Currency $currency): array => [
                'id' => $currency->id,
                'code' => $currency->code,
                'name' => $currency->name,
                'symbol' => $currency->symbol,
                'isDefault' => $currency->is_default,
            ])
            ->all()));
    }
}
