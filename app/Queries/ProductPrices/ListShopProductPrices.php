<?php

namespace App\Queries\ProductPrices;

use App\Queries\Currencies\ListActiveCurrencies;
use App\Services\PricingService;
use Illuminate\Support\Collection;

class ListShopProductPrices
{
    public function __construct(
        private readonly ListCurrentProductPrices $listCurrentProductPrices,
        private readonly ListActiveCurrencies $listActiveCurrencies,
        private readonly PricingService $pricingService,
    ) {}

    /**
     * Get the current price of the given products in every active currency
     * they have a price set in, grouped by product id (see
     * PricingService::pricesInCurrencies). Amounts are in the minor unit.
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

        return $this->pricingService->pricesInCurrencies($currentPrices, $this->listActiveCurrencies->handle());
    }
}
