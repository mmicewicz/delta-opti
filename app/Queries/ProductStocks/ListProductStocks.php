<?php

namespace App\Queries\ProductStocks;

use App\Models\ProductStock;
use Illuminate\Support\Collection;

class ListProductStocks
{
    /**
     * Get the stock of the given products in every place, grouped by
     * product id. Stock changes with every order, so it is read apart from
     * the product data.
     *
     * @param  list<int>  $productIds
     * @return Collection<int, list<array{placeId: int, quantity: int}>>
     */
    public function handle(array $productIds): Collection
    {
        if ($productIds === []) {
            return collect();
        }

        /** @var Collection<int, list<array{placeId: int, quantity: int}>> $stocks */
        $stocks = ProductStock::query()
            ->whereIn('product_id', $productIds)
            ->orderBy('place_id')
            ->get(['product_id', 'place_id', 'quantity'])
            ->groupBy('product_id')
            ->map(fn (Collection $stocks): array => $stocks
                ->map(fn (ProductStock $stock): array => [
                    'placeId' => $stock->place_id,
                    'quantity' => $stock->quantity,
                ])
                ->values()
                ->all());

        return $stocks;
    }
}
