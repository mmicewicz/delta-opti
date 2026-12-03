<?php

namespace App\Queries\ProductPrices;

use App\Models\ProductPrice;
use Illuminate\Support\Collection;

class ListCurrentProductPrices
{
    /**
     * Get the current price (the latest one pushed) in every currency for
     * the given products, grouped by product id. Amounts are in the minor
     * unit.
     *
     * @param  list<int>  $productIds
     * @return Collection<int, list<array{currencyId: int, taxId: int|null, taxRate: int, net: int, gross: int, createdAt: string|null}>>
     */
    public function handle(array $productIds): Collection
    {
        if ($productIds === []) {
            return collect();
        }

        /** @var Collection<int, list<array{currencyId: int, taxId: int|null, taxRate: int, net: int, gross: int, createdAt: string|null}>> $currentPrices */
        $currentPrices = ProductPrice::query()
            ->whereIn('id', ProductPrice::query()
                ->selectRaw('max(id)')
                ->whereIn('product_id', $productIds)
                ->groupBy('product_id', 'currency_id'))
            ->orderBy('currency_id')
            ->get()
            ->groupBy('product_id')
            ->map(fn (Collection $prices): array => $prices
                ->map(fn (ProductPrice $price): array => [
                    'currencyId' => $price->currency_id,
                    'taxId' => $price->tax_id,
                    'taxRate' => $price->tax_rate,
                    'net' => $price->net,
                    'gross' => $price->gross,
                    'createdAt' => $price->created_at?->toIso8601String(),
                ])
                ->values()
                ->all());

        return $currentPrices;
    }
}
