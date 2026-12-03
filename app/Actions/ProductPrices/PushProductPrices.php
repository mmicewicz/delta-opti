<?php

namespace App\Actions\ProductPrices;

use App\Data\ProductPriceData;
use App\Models\Product;
use App\Models\ProductPrice;
use App\Models\Tax;

class PushProductPrices
{
    /**
     * Put new prices on top of the product's price stack. Older prices are
     * never changed or removed; a price equal to the current one in its
     * currency is skipped, so saving an unchanged form adds no history.
     *
     * @param  list<ProductPriceData>  $prices
     */
    public function handle(Product $product, array $prices): void
    {
        if ($prices === []) {
            return;
        }

        $taxRates = Tax::query()
            ->whereIn('id', array_map(fn (ProductPriceData $price): int => $price->taxId, $prices))
            ->pluck('rate', 'id');

        foreach ($prices as $price) {
            $taxRate = (int) $taxRates->get($price->taxId);

            $current = $product->prices()
                ->where('currency_id', $price->currencyId)
                ->latest('id')
                ->first();

            if ($current instanceof ProductPrice
                && $current->net === $price->net
                && $current->gross === $price->gross
                && $current->tax_rate === $taxRate
                && $current->tax_id === $price->taxId) {
                continue;
            }

            $product->prices()->create([
                'currency_id' => $price->currencyId,
                'tax_id' => $price->taxId,
                'tax_rate' => $taxRate,
                'net' => $price->net,
                'gross' => $price->gross,
            ]);
        }
    }
}
