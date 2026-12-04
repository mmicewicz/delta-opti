<?php

namespace App\Queries\Carts;

use App\Helpers\ShopProduct;
use App\Models\Cart;
use App\Models\CartItem;
use App\Queries\ProductPrices\ListShopProductPrices;
use App\Queries\ProductStocks\ListAvailableUnits;
use Illuminate\Support\Collection;

class ShowShopCart
{
    public function __construct(
        private readonly ListShopProductPrices $listShopProductPrices,
        private readonly ListAvailableUnits $listAvailableUnits,
    ) {}

    /**
     * Get the products in the unpaid cart of the given session, oldest
     * first, shaped for the shop cart: the card data with the price in
     * every active currency, so the page can switch currencies itself, plus
     * the SKU, the units in the cart and the most units the cart may hold:
     * the stock across all places less what other carts and unfulfilled
     * orders reserve. Empty when the session has no cart yet.
     *
     * @return Collection<int, array{id: int, name: string, slug: string, categorySlug: string|null, shortDescription: string|null, imageUrl: string|null, isPromotion: bool, prices: list<array{currencyId: int, taxRate: int, net: int, gross: int, isConverted: bool}>, sku: string, quantity: int, stock: int}>
     */
    public function handle(string $sessionId): Collection
    {
        $cart = Cart::query()
            ->where('session_id', $sessionId)
            ->whereNull('paid_at')
            ->with(['items' => fn ($query) => $query->oldest('id'), 'items.product.defaultCategory:id,slug'])
            ->first();

        if ($cart === null || $cart->items->isEmpty()) {
            return collect();
        }

        /** @var list<int> $productIds */
        $productIds = $cart->items->pluck('product_id')->all();
        $shopPrices = $this->listShopProductPrices->handle($productIds);
        $available = $this->listAvailableUnits->handle($productIds, $cart->id);

        return $cart->items->map(fn (CartItem $item): array => [
            ...ShopProduct::card($item->product, $shopPrices),
            'sku' => $item->product->sku,
            'quantity' => $item->quantity,
            'stock' => $available->get($item->product_id, 0),
        ])->values();
    }
}
