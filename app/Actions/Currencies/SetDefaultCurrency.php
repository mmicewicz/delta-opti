<?php

namespace App\Actions\Currencies;

use App\Enums\CacheTag;
use App\Models\Currency;
use Illuminate\Support\Facades\DB;

class SetDefaultCurrency
{
    /**
     * Make the given currency the only default one. The default currency
     * is the one prices are entered in, so it is always active.
     * Everything cached with currencies is flushed.
     */
    public function handle(Currency $currency): void
    {
        DB::transaction(function () use ($currency): void {
            Currency::query()
                ->whereKeyNot($currency->getKey())
                ->where('is_default', true)
                ->update(['is_default' => false]);

            $currency->update(['is_default' => true, 'is_active' => true]);
        });

        CacheTag::Currencies->flush();
    }
}
