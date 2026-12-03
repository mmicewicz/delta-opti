<?php

namespace App\Actions\Currencies;

use App\Models\Currency;

class DeleteCurrency
{
    /**
     * Delete the given currency.
     */
    public function handle(Currency $currency): void
    {
        $currency->delete();
    }
}
