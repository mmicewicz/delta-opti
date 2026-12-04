<?php

namespace App\Queries\Currencies;

use App\Enums\CacheKey;
use App\Models\Currency;

class FindDefaultCurrency
{
    /**
     * Get the default currency, the one prices are shown and entered in.
     *
     * @return array{id: int, code: string, name: string, symbol: string}|null
     */
    public function handle(): ?array
    {
        return CacheKey::DefaultCurrency->remember(function (): ?array {
            $currency = Currency::query()->where('is_default', true)->first();

            if ($currency === null) {
                return null;
            }

            return [
                'id' => $currency->id,
                'code' => $currency->code,
                'name' => $currency->name,
                'symbol' => $currency->symbol,
            ];
        });
    }
}
