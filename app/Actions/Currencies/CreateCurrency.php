<?php

namespace App\Actions\Currencies;

use App\Data\CurrencyData;
use App\Models\Currency;
use Illuminate\Support\Facades\DB;

class CreateCurrency
{
    public function __construct(private SetDefaultCurrency $setDefaultCurrency) {}

    /**
     * Create a new currency. The first currency becomes the default one
     * on its own, since there must always be a default currency.
     */
    public function handle(CurrencyData $data): Currency
    {
        return DB::transaction(function () use ($data): Currency {
            $currency = Currency::create([
                'code' => $data->code,
                'name' => $data->name,
                'symbol' => $data->symbol,
                'is_active' => $data->isActive,
            ]);

            if ($data->isDefault || ! Currency::query()->where('is_default', true)->exists()) {
                $this->setDefaultCurrency->handle($currency);
            }

            return $currency;
        });
    }
}
