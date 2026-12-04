<?php

namespace App\Queries\ProductStocks;

use App\Models\ProductStock;
use Illuminate\Support\Collection;

class ListAvailableUnits
{
    public function __construct(
        private readonly ListReservedUnits $listReservedUnits,
    ) {}

    /**
     * Get, for each of the given products, how many units are free to
     * sell: the stock across all places less the units reserved in carts
     * and in orders not fulfilled yet, never below zero. One cart, usually
     * the buyer's own, can be left out of the reservations, which gives how
     * many units that cart may hold.
     *
     * @param  list<int>  $productIds
     * @return Collection<int, int<0, max>>
     */
    public function handle(array $productIds, ?int $exceptCartId = null): Collection
    {
        if ($productIds === []) {
            return collect();
        }

        $inStock = ProductStock::query()
            ->whereIn('product_id', $productIds)
            ->groupBy('product_id')
            ->selectRaw('product_id, sum(quantity) as quantity')
            ->pluck('quantity', 'product_id');
        $reserved = $this->listReservedUnits->handle($productIds, $exceptCartId);

        return collect($productIds)->mapWithKeys(fn (int $productId): array => [
            $productId => max(0, (int) $inStock->get($productId, 0) - $reserved[$productId]['inCarts'] - $reserved[$productId]['inOrders']),
        ]);
    }
}
