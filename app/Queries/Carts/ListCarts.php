<?php

namespace App\Queries\Carts;

use App\Models\Cart;
use App\Models\CartItem;
use App\Queries\ProductPrices\ListCurrentProductPrices;
use Illuminate\Pagination\LengthAwarePaginator;

class ListCarts
{
    public function __construct(
        private readonly ListCurrentProductPrices $listCurrentProductPrices,
    ) {}

    /**
     * Get a page of carts, most recently changed first, with their reserved
     * products priced at the current price in the cart's currency, shaped
     * for the admin listing. A product without a price in that currency has
     * null amounts and is left out of the totals. Amounts are in the minor
     * unit.
     *
     * @return LengthAwarePaginator<int, array{id: int, sessionId: string, currencyCode: string, totalNet: int, totalGross: int, items: list<array{id: int, productId: int, productName: string, productSku: string, quantity: int, net: int|null, gross: int|null}>, createdAt: string|null, updatedAt: string|null}>
     */
    public function handle(int $perPage = 15): LengthAwarePaginator
    {
        $carts = Cart::query()
            ->with(['currency', 'items.product'])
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

        return $carts->through(function (Cart $cart) use ($currentPrices): array {
            $items = $cart->items
                ->map(function (CartItem $item) use ($cart, $currentPrices): array {
                    $price = collect($currentPrices->get($item->product_id, []))
                        ->firstWhere('currencyId', $cart->currency_id);

                    return [
                        'id' => $item->id,
                        'productId' => $item->product_id,
                        'productName' => $item->product->name,
                        'productSku' => $item->product->sku,
                        'quantity' => $item->quantity,
                        'net' => $price['net'] ?? null,
                        'gross' => $price['gross'] ?? null,
                    ];
                })
                ->values();

            return [
                'id' => $cart->id,
                'sessionId' => $cart->session_id,
                'currencyCode' => $cart->currency->code,
                'totalNet' => (int) $items->sum(fn (array $item): int => ($item['net'] ?? 0) * $item['quantity']),
                'totalGross' => (int) $items->sum(fn (array $item): int => ($item['gross'] ?? 0) * $item['quantity']),
                'items' => $items->all(),
                'createdAt' => $cart->created_at?->toIso8601String(),
                'updatedAt' => $cart->updated_at?->toIso8601String(),
            ];
        });
    }
}
