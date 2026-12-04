<?php

namespace App\Queries\Products;

use App\Enums\CacheKey;
use App\Helpers\ShopProduct;
use App\Models\Cart;
use App\Models\Product;
use App\Queries\ProductPrices\ListShopProductPrices;
use App\Queries\ProductStocks\ListAvailableUnits;

class ShowShopProduct
{
    public function __construct(
        private readonly ListShopProductPrices $listShopProductPrices,
        private readonly ListAvailableUnits $listAvailableUnits,
    ) {}

    /**
     * Get a product for its shop page: the card data with its price in
     * every active currency, plus the description, all images and the
     * default category, all cached. The stock is never cached: it is what
     * the buyer of the given session can still add to their cart, the
     * units across all places less those reserved in carts (their own
     * included) and in orders not fulfilled yet.
     *
     * @return array{id: int, name: string, slug: string, categorySlug: string|null, shortDescription: string|null, imageUrl: string|null, isPromotion: bool, prices: list<array{currencyId: int, taxRate: int, net: int, gross: int, isConverted: bool}>, sku: string, description: string|null, imageUrls: list<string>, category: array{name: string, slug: string}|null, stock: int}
     */
    public function handle(Product $product, string $sessionId): array
    {
        $cart = Cart::query()->where('session_id', $sessionId)->whereNull('paid_at')->first();
        $inOwnCart = (int) $cart?->items()->where('product_id', $product->id)->value('quantity');
        $available = $this->listAvailableUnits->handle([$product->id], $cart?->id)->get($product->id, 0);

        return [
            ...CacheKey::ShopProduct->remember(fn (): array => $this->details($product), [$product->id]),
            'stock' => max(0, $available - $inOwnCart),
        ];
    }

    /**
     * Get what the product page shows of the product itself.
     *
     * @return array{id: int, name: string, slug: string, categorySlug: string|null, shortDescription: string|null, imageUrl: string|null, isPromotion: bool, prices: list<array{currencyId: int, taxRate: int, net: int, gross: int, isConverted: bool}>, sku: string, description: string|null, imageUrls: list<string>, category: array{name: string, slug: string}|null}
     */
    private function details(Product $product): array
    {
        $product->loadMissing('defaultCategory');
        $shopPrices = $this->listShopProductPrices->handle([$product->id]);
        $category = $product->defaultCategory;

        return [
            ...ShopProduct::card($product, $shopPrices),
            'sku' => $product->sku,
            'description' => $product->description,
            'imageUrls' => array_column($product->imagesWithUrls(), 'url'),
            'category' => $category === null ? null : [
                'name' => $category->name,
                'slug' => $category->slug,
            ],
        ];
    }
}
