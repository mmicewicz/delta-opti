<?php

namespace App\Queries\Carts;

use App\Data\SortData;
use App\Helpers\CartPricing;
use App\Models\Cart;
use App\Queries\ProductPrices\ListCurrentProductPrices;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;

class ListCarts
{
    public function __construct(
        private readonly ListCurrentProductPrices $listCurrentProductPrices,
    ) {}

    /**
     * Get a page of carts, shaped for the admin listing: only what the
     * table shows. The full cart is read by ShowCart. The total uses the
     * current price in the cart's currency; products without one are left
     * out. Amounts are in the minor unit. The status tells a paid cart, which
     * became an order, from one that still reserves its products and one
     * whose reservation ran out. Carts are sorted by the requested
     * column, or most recently changed first; the total is priced after the
     * page is read, so the listing cannot be sorted by it.
     *
     * @return LengthAwarePaginator<int, array{id: int, number: string, currencyCode: string, productsCount: int, unitsCount: int, totalGross: int, status: 'paid'|'reserving'|'expired', paidAt: string|null, updatedAt: string|null}>
     */
    public function handle(SortData $sort = new SortData, int $perPage = 15): LengthAwarePaginator
    {
        $sortColumn = [
            'number' => 'number',
            'products' => 'items_count',
            'updatedAt' => 'updated_at',
        ][$sort->column ?? ''] ?? null;

        $carts = Cart::query()
            ->with(['currency:id,code', 'items:id,cart_id,product_id,quantity'])
            ->withCount('items')
            ->when(
                $sortColumn,
                fn (Builder $query, string $column) => $query->orderBy($column, $sort->direction)->orderBy('id', $sort->direction),
                fn (Builder $query) => $query->latest('updated_at')->orderByDesc('id'),
            )
            ->paginate($perPage)
            ->withQueryString();

        /** @var list<int> $productIds */
        $productIds = $carts->getCollection()
            ->flatMap(fn (Cart $cart) => $cart->items->pluck('product_id'))
            ->unique()
            ->values()
            ->all();
        $currentPrices = $this->listCurrentProductPrices->handle($productIds);

        return $carts->through(fn (Cart $cart): array => [
            'id' => $cart->id,
            'number' => $cart->number,
            'currencyCode' => $cart->currency->code,
            'productsCount' => $cart->items->count(),
            'unitsCount' => (int) $cart->items->sum('quantity'),
            'totalGross' => CartPricing::totals($cart, $currentPrices)['gross'],
            'status' => $cart->isPaid() ? 'paid' : ($cart->isReserving() ? 'reserving' : 'expired'),
            'paidAt' => $cart->paid_at?->toIso8601String(),
            'updatedAt' => $cart->updated_at?->toIso8601String(),
        ]);
    }
}
