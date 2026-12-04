<?php

namespace App\Queries\ProductPrices;

use App\Models\ProductPrice;
use App\Queries\Currencies\ListActiveCurrencies;
use App\Queries\ExchangeRates\ListNbpExchangeRates;
use Illuminate\Support\Collection;

class ListShopProductPrices
{
    /**
     * The NBP rates, read once per call and only when a price has to be
     * converted.
     *
     * @var array<string, float>|null
     */
    private ?array $rates = null;

    public function __construct(
        private readonly ListCurrentProductPrices $listCurrentProductPrices,
        private readonly ListActiveCurrencies $listActiveCurrencies,
        private readonly ListNbpExchangeRates $listNbpExchangeRates,
    ) {}

    /**
     * Get the price of the given products in every active currency, grouped
     * by product id. A price set for a currency is shown as it is; for any
     * other currency the base price (the one in the default currency, or
     * else the first one set) is converted at the NBP rate and its gross
     * recalculated with the same VAT rate. A currency NBP gives no rate for
     * is left out. Amounts are in the minor unit.
     *
     * @param  list<int>  $productIds
     * @return Collection<int, list<array{currencyId: int, taxRate: int, net: int, gross: int, isConverted: bool}>>
     */
    public function handle(array $productIds): Collection
    {
        $this->rates = null;
        $currentPrices = $this->listCurrentProductPrices->handle($productIds);

        if ($currentPrices->isEmpty()) {
            return collect();
        }

        $currencies = $this->listActiveCurrencies->handle();

        return $currentPrices->map(function (array $prices) use ($currencies): array {
            $pricesByCurrency = collect($prices)->keyBy('currencyId');
            $baseCurrency = $currencies->first(fn (array $currency): bool => $pricesByCurrency->has($currency['id']));

            if ($baseCurrency === null) {
                return [];
            }

            /** @var array{currencyId: int, taxId: int|null, taxRate: int, net: int, gross: int, createdAt: string|null} $basePrice */
            $basePrice = $pricesByCurrency->get($baseCurrency['id']);
            $shopPrices = [];

            foreach ($currencies as $currency) {
                $price = $pricesByCurrency->get($currency['id']);

                if ($price !== null) {
                    $shopPrices[] = [
                        'currencyId' => $currency['id'],
                        'taxRate' => $price['taxRate'],
                        'net' => $price['net'],
                        'gross' => $price['gross'],
                        'isConverted' => false,
                    ];

                    continue;
                }

                $rate = $this->rateBetween($baseCurrency['code'], $currency['code']);

                if ($rate === null) {
                    continue;
                }

                $net = (int) round($basePrice['net'] * $rate);

                $shopPrices[] = [
                    'currencyId' => $currency['id'],
                    'taxRate' => $basePrice['taxRate'],
                    'net' => $net,
                    'gross' => ProductPrice::grossFromNet($net, $basePrice['taxRate']),
                    'isConverted' => true,
                ];
            }

            return $shopPrices;
        });
    }

    /**
     * Get how many units of the "to" currency one unit of the "from"
     * currency is worth. NBP quotes every currency in PLN, so the rate goes
     * through PLN.
     */
    private function rateBetween(string $fromCode, string $toCode): ?float
    {
        $this->rates ??= $this->listNbpExchangeRates->handle()['rates'] ?? [];

        $from = $this->rates[$fromCode] ?? null;
        $to = $this->rates[$toCode] ?? null;

        return $from === null || $to === null || $to == 0.0 ? null : $from / $to;
    }
}
