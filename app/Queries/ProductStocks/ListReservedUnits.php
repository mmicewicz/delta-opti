<?php

namespace App\Queries\ProductStocks;

use App\Models\CartItem;
use App\Models\OrderItem;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class ListReservedUnits
{
    /**
     * Get, for each of the given products, how many units are reserved and
     * not free to sell: units in carts that still reserve them (unpaid and
     * changed within the reservation time) and units in orders that wait
     * for a worker to send them. Reservations are not tied to a place; the
     * place is chosen only when the order is fulfilled. One cart, usually
     * the buyer's own, can be left out.
     *
     * @param  list<int>  $productIds
     * @return Collection<int, array{inCarts: int, inOrders: int}>
     */
    public function handle(array $productIds, ?int $exceptCartId = null): Collection
    {
        if ($productIds === []) {
            return collect();
        }

        $inCarts = CartItem::query()
            ->whereIn('product_id', $productIds)
            ->whereHas('cart', fn (Builder $query) => $query
                ->reserving()
                ->when($exceptCartId, fn (Builder $query, int $cartId) => $query->whereKeyNot($cartId)))
            ->groupBy('product_id')
            ->selectRaw('product_id, sum(quantity) as quantity')
            ->pluck('quantity', 'product_id');

        $inOrders = OrderItem::query()
            ->whereIn('product_id', $productIds)
            ->whereHas('order', fn (Builder $query) => $query->awaitingFulfilment())
            ->groupBy('product_id')
            ->selectRaw('product_id, sum(quantity) as quantity')
            ->pluck('quantity', 'product_id');

        return collect($productIds)->mapWithKeys(fn (int $productId): array => [$productId => [
            'inCarts' => (int) $inCarts->get($productId, 0),
            'inOrders' => (int) $inOrders->get($productId, 0),
        ]]);
    }
}
