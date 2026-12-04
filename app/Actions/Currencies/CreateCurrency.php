<?php

namespace App\Actions\Currencies;

use App\Data\CurrencyData;
use App\Enums\CacheTag;
use App\Models\Currency;
use Illuminate\Support\Facades\DB;

class CreateCurrency
{
    public function __construct(private SetDefaultCurrency $setDefaultCurrency) {}

    /**
     * Create a new currency. The first currency becomes the default one
     * on its own, since there must always be a default currency.
     * Everything cached with currencies is flushed.
     */
    public function handle(CurrencyData $data): Currency
    {
        $currency = DB::transaction(function () use ($data): Currency {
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

        CacheTag::Currencies->flush();

        return $currency;
    }
}
