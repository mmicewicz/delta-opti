<?php

namespace App\Queries\Products;

use App\Enums\CacheKey;
use App\Helpers\ShopProduct;
use App\Models\Product;
use App\Queries\ProductPrices\ListShopProductPrices;
use Illuminate\Pagination\LengthAwarePaginator;

class SearchShopProducts
{
    public function __construct(
        private readonly ListShopProductPrices $listShopProductPrices,
    ) {}

    /**
     * Get a page of the products for sale whose name or SKU contains the
     * searched phrase, newest first, shaped for the shop product cards.
     *
     * @return LengthAwarePaginator<int, array{id: int, name: string, slug: string, categorySlug: string|null, shortDescription: string|null, imageUrl: string|null, isPromotion: bool, prices: list<array{currencyId: int, taxRate: int, net: int, gross: int, isConverted: bool}>}>
     */
    public function handle(string $search, int $perPage = 12): LengthAwarePaginator
    {
        return ShopProduct::cachedPage(CacheKey::SearchedProducts, [sha1($search)], $perPage, function () use ($search, $perPage): LengthAwarePaginator {
            $products = ShopProduct::forSale(Product::query())
                ->whereAny(['name', 'sku'], 'like', '%'.addcslashes($search, '\%_').'%')
                ->latest('id')
                ->paginate($perPage);

            /** @var list<int> $productIds */
            $productIds = array_map(fn (Product $product): int => $product->id, $products->items());
            $shopPrices = $this->listShopProductPrices->handle($productIds);

            return $products->through(fn (Product $product): array => ShopProduct::card($product, $shopPrices));
        });
    }
}
