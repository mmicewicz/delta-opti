<?php

namespace App\Actions\Currencies;

use App\Data\CurrencyData;
use App\Models\Currency;

class UpdateCurrency
{
    /**
     * Update the given currency.
     */
    public function handle(Currency $currency, CurrencyData $data): Currency
    {
        $currency->update([
            'code' => $data->code,
            'name' => $data->name,
            'symbol' => $data->symbol,
            'is_active' => $data->isActive,
        ]);

        return $currency;
    }
}
