<?php

namespace App\Queries\ExchangeRates;

use App\Enums\CacheKey;
use App\Enums\CacheTag;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

class ListNbpExchangeRates
{
    /**
     * Get the average exchange rates from the latest NBP table A, as the
     * price in PLN of one unit of each currency (PLN itself is 1). The
     * table changes once per business day, so it is cached for an hour;
     * a failed request is not cached, so the next call tries again. A
     * fresh table flushes the prices converted at the previous one.
     *
     * @return array{date: string, rates: array<string, float>}|null
     */
    public function handle(): ?array
    {
        $cached = CacheKey::NbpExchangeRates->store()->get(CacheKey::NbpExchangeRates->key());

        if (is_array($cached)) {
            /** @var array{date: string, rates: array<string, float>} $cached */
            return $cached;
        }

        try {
            $response = Http::baseUrl((string) config('services.nbp.url'))
                ->acceptJson()
                ->timeout(5)
                ->retry(2, 200, throw: false)
                ->get('exchangerates/tables/A');
        } catch (ConnectionException) {
            return null;
        }

        $table = $response->successful() ? $response->json('0') : null;

        if (! is_array($table) || ! is_array($table['rates'] ?? null) || ! is_string($table['effectiveDate'] ?? null)) {
            return null;
        }

        $rates = ['PLN' => 1.0];

        foreach ($table['rates'] as $rate) {
            if (is_array($rate) && is_string($rate['code'] ?? null) && is_numeric($rate['mid'] ?? null)) {
                $rates[$rate['code']] = (float) $rate['mid'];
            }
        }

        $exchangeRates = ['date' => $table['effectiveDate'], 'rates' => $rates];

        CacheTag::ExchangeRates->flush();
        CacheKey::NbpExchangeRates->store()->put(CacheKey::NbpExchangeRates->key(), $exchangeRates, CacheKey::NbpExchangeRates->ttl());

        return $exchangeRates;
    }
}
