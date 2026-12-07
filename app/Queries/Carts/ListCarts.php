<?php

namespace App\Queries\Carts;

use App\Data\SortData;
use App\Models\Cart;
use App\Models\CartItem;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;

class ListCarts
{
    /**
     * Get a page of carts, shaped for the admin listing: only what the
     * table shows. The full cart is read by ShowCart. The units and the
     * total are summed in the database, so the listing can be sorted by
     * them; the total uses the current price (the latest one pushed) in the
     * cart's currency, and products without one are left out, as in
     * PricingService::cartTotals. Amounts are in the minor unit. The status tells a paid
     * cart, which became an order, from one that still reserves its products
     * and one whose reservation ran out. Carts are sorted by the requested
     * column, or most recently changed first.
     *
     * @return LengthAwarePaginator<int, array{id: int, number: string, currencyCode: string, productsCount: int, unitsCount: int, totalGross: int, status: 'paid'|'reserving'|'expired', paidAt: string|null, updatedAt: string|null}>
     */
    public function handle(SortData $sort = new SortData, int $perPage = 15): LengthAwarePaginator
    {
        $sortColumn = [
            'number' => 'number',
            'products' => 'items_count',
            'units' => 'units_count',
            'total' => 'total_gross',
            'updatedAt' => 'updated_at',
        ][$sort->column ?? ''] ?? null;

        /** @var LengthAwarePaginator<int, array{id: int, number: string, currencyCode: string, productsCount: int, unitsCount: int, totalGross: int, status: 'paid'|'reserving'|'expired', paidAt: string|null, updatedAt: string|null}> $carts */
        $carts = Cart::query()
            ->select('carts.*')
            ->with('currency:id,code')
            ->withCount('items')
            ->withSum('items as units_count', 'quantity')
            ->addSelect(['total_gross' => $this->totalGross()])
            ->when(
                $sortColumn,
                fn (Builder $query, string $column) => $query->orderBy($column, $sort->direction)->orderBy('id', $sort->direction),
                fn (Builder $query) => $query->latest('updated_at')->orderByDesc('id'),
            )
            ->paginate($perPage)
            ->withQueryString()
            ->through(fn (Cart $cart): array => [
                'id' => $cart->id,
                'number' => $cart->number,
                'currencyCode' => $cart->currency->code,
                'productsCount' => (int) $cart->getAttribute('items_count'),
                'unitsCount' => (int) $cart->getAttribute('units_count'),
                'totalGross' => (int) $cart->getAttribute('total_gross'),
                'status' => $cart->isPaid() ? 'paid' : ($cart->isReserving() ? 'reserving' : 'expired'),
                'paidAt' => $cart->paid_at?->toIso8601String(),
                'updatedAt' => $cart->updated_at?->toIso8601String(),
            ]);

        return $carts;
    }

    /**
     * Get the subquery summing a cart's items at the current gross price
     * in the cart's currency.
     *
     * @return Builder<CartItem>
     */
    private function totalGross(): Builder
    {
        return CartItem::query()
            ->selectRaw('coalesce(sum(cart_items.quantity * product_prices.gross), 0)')
            ->join('product_prices', 'product_prices.product_id', '=', 'cart_items.product_id')
            ->whereColumn('cart_items.cart_id', 'carts.id')
            ->whereColumn('product_prices.currency_id', 'carts.currency_id')
            ->whereRaw('product_prices.id = (select max(current_prices.id) from product_prices as current_prices where current_prices.product_id = cart_items.product_id and current_prices.currency_id = carts.currency_id)');
    }
}
