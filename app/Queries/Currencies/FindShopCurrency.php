<?php

namespace App\Queries\Currencies;

use Illuminate\Contracts\Session\Session;

class FindShopCurrency
{
    /**
     * The session key holding the currency the buyer chose.
     */
    public const string SESSION_KEY = 'shop_currency_id';

    public function __construct(
        private readonly ListActiveCurrencies $listActiveCurrencies,
    ) {}

    /**
     * Get the currency the buyer sees prices in: the one they chose, while
     * it is still active, or else the default currency, as long as it is
     * active.
     *
     * @return array{id: int, code: string, name: string, symbol: string}|null
     */
    public function handle(Session $session): ?array
    {
        $selectedCurrencyId = $session->get(self::SESSION_KEY);
        $currencies = $this->listActiveCurrencies->handle();

        $currency = (is_int($selectedCurrencyId) ? $currencies->firstWhere('id', $selectedCurrencyId) : null)
            ?? $currencies->firstWhere('isDefault', true);

        if ($currency === null) {
            return null;
        }

        return [
            'id' => $currency['id'],
            'code' => $currency['code'],
            'name' => $currency['name'],
            'symbol' => $currency['symbol'],
        ];
    }
}
