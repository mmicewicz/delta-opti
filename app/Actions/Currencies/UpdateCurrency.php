<?php

namespace App\Actions\Currencies;

use App\Data\CurrencyData;
use App\Enums\CacheTag;
use App\Models\Currency;
use Illuminate\Support\Facades\DB;

class UpdateCurrency
{
    public function __construct(private SetDefaultCurrency $setDefaultCurrency) {}

    /**
     * Update the given currency. Marking it as default takes the role
     * away from the previous default currency. Everything cached with
     * currencies is flushed.
     */
    public function handle(Currency $currency, CurrencyData $data): Currency
    {
        DB::transaction(function () use ($currency, $data): void {
            $currency->update([
                'code' => $data->code,
                'name' => $data->name,
                'symbol' => $data->symbol,
                'is_active' => $data->isActive,
            ]);

            if ($data->isDefault && ! $currency->is_default) {
                $this->setDefaultCurrency->handle($currency);
            }
        });

        CacheTag::Currencies->flush();

        return $currency;
    }
}
