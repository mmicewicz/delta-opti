<?php

namespace App\Queries\Carts;

use App\Helpers\CartPricing;
use App\Models\Cart;
use App\Queries\ProductPrices\ListCurrentProductPrices;
use Illuminate\Pagination\LengthAwarePaginator;

class ListCarts
{
    public function __construct(
        private readonly ListCurrentProductPrices $listCurrentProductPrices,
    ) {}

    /**
     * Get a page of carts, most recently changed first, shaped for the admin
     * listing: only what the table shows. The full cart is read by ShowCart.
     * The total uses the current price in the cart's currency; products
     * without one are left out. Amounts are in the minor unit.
     *
     * @return LengthAwarePaginator<int, array{id: int, number: string, currencyCode: string, productsCount: int, unitsCount: int, totalGross: int, updatedAt: string|null}>
     */
    public function handle(int $perPage = 15): LengthAwarePaginator
    {
        $carts = Cart::query()
            ->with(['currency:id,code', 'items:id,cart_id,product_id,quantity'])
            ->latest('updated_at')
            ->orderByDesc('id')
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
            'updatedAt' => $cart->updated_at?->toIso8601String(),
        ]);
    }
}
