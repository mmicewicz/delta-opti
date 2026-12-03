<?php

namespace App\Actions\Currencies;

use App\Data\CurrencyData;
use App\Models\Currency;

class CreateCurrency
{
    /**
     * Create a new currency.
     */
    public function handle(CurrencyData $data): Currency
    {
        return Currency::create([
            'code' => $data->code,
            'name' => $data->name,
            'symbol' => $data->symbol,
            'is_active' => $data->isActive,
        ]);
    }
}
