<?php

namespace App\Queries\Currencies;

use App\Models\Currency;
use Illuminate\Contracts\Session\Session;

class FindShopCurrency
{
    /**
     * The session key holding the currency the buyer chose.
     */
    public const string SESSION_KEY = 'shop_currency_id';

    /**
     * Get the currency the buyer sees prices in: the one they chose, while
     * it is still active, or else the default currency.
     *
     * @return array{id: int, code: string, name: string, symbol: string}|null
     */
    public function handle(Session $session): ?array
    {
        $selectedCurrencyId = $session->get(self::SESSION_KEY);

        $currency = is_int($selectedCurrencyId)
            ? Currency::query()->where('is_active', true)->find($selectedCurrencyId)
            : null;

        $currency ??= Currency::query()
            ->where('is_active', true)
            ->where('is_default', true)
            ->first();

        if ($currency === null) {
            return null;
        }

        return [
            'id' => $currency->id,
            'code' => $currency->code,
            'name' => $currency->name,
            'symbol' => $currency->symbol,
        ];
    }
}
