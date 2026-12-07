<?php

namespace App\Queries\ProductPrices;

use App\Queries\Currencies\ListActiveCurrencies;
use Illuminate\Support\Collection;

class ListShopProductPrices
{
    public function __construct(
        private readonly ListCurrentProductPrices $listCurrentProductPrices,
        private readonly ListActiveCurrencies $listActiveCurrencies,
    ) {}

    /**
     * Get the price of the given products in every active currency they
     * have a price set in, grouped by product id. Prices are never
     * converted: in a currency without a price of its own the product is
     * unavailable. Amounts are in the minor unit.
     *
     * @param  list<int>  $productIds
     * @return Collection<int, list<array{currencyId: int, taxRate: int, net: int, gross: int}>>
     */
    public function handle(array $productIds): Collection
    {
        $currentPrices = $this->listCurrentProductPrices->handle($productIds);

        if ($currentPrices->isEmpty()) {
            return collect();
        }

        $currencies = $this->listActiveCurrencies->handle();

        return $currentPrices->map(function (array $prices) use ($currencies): array {
            $pricesByCurrency = collect($prices)->keyBy('currencyId');
            $shopPrices = [];

            foreach ($currencies as $currency) {
                $price = $pricesByCurrency->get($currency['id']);

                if ($price !== null) {
                    $shopPrices[] = [
                        'currencyId' => $currency['id'],
                        'taxRate' => $price['taxRate'],
                        'net' => $price['net'],
                        'gross' => $price['gross'],
                    ];
                }
            }

            return $shopPrices;
        });
    }
}
