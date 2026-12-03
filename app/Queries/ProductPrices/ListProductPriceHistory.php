<?php

namespace App\Queries\ProductPrices;

use App\Models\Currency;
use App\Models\Product;
use App\Models\ProductPrice;
use Illuminate\Pagination\LengthAwarePaginator;

class ListProductPriceHistory
{
    /**
     * Get one page of a product's price history in a currency, newest
     * first. Amounts are in the minor unit.
     *
     * @return LengthAwarePaginator<int, array{id: int, taxRate: int, net: int, gross: int, createdAt: string|null}>
     */
    public function handle(Product $product, Currency $currency, int $perPage = 5): LengthAwarePaginator
    {
        return $product->prices()
            ->where('currency_id', $currency->id)
            ->latest('id')
            ->paginate($perPage)
            ->through(fn (ProductPrice $price): array => [
                'id' => $price->id,
                'taxRate' => $price->tax_rate,
                'net' => $price->net,
                'gross' => $price->gross,
                'createdAt' => $price->created_at?->toIso8601String(),
            ]);
    }
}
