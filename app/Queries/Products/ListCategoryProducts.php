<?php

namespace App\Queries\Products;

use App\Enums\CacheKey;
use App\Helpers\ShopProduct;
use App\Models\Category;
use App\Models\Product;
use App\Queries\ProductPrices\ListShopProductPrices;
use Illuminate\Pagination\LengthAwarePaginator;

class ListCategoryProducts
{
    public function __construct(
        private readonly ListShopProductPrices $listShopProductPrices,
    ) {}

    /**
     * Get a page of the products of a category that are for sale, newest
     * first, shaped for the shop product cards.
     *
     * @return LengthAwarePaginator<int, array{id: int, name: string, slug: string, categorySlug: string|null, shortDescription: string|null, imageUrl: string|null, isPromotion: bool, prices: list<array{currencyId: int, taxRate: int, net: int, gross: int, isConverted: bool}>}>
     */
    public function handle(Category $category, int $perPage = 12): LengthAwarePaginator
    {
        return ShopProduct::cachedPage(CacheKey::CategoryProducts, [$category->id], $perPage, function () use ($category, $perPage): LengthAwarePaginator {
            $products = ShopProduct::forSale(Product::query())
                ->where('default_category_id', $category->id)
                ->latest('id')
                ->paginate($perPage);

            /** @var list<int> $productIds */
            $productIds = array_map(fn (Product $product): int => $product->id, $products->items());
            $shopPrices = $this->listShopProductPrices->handle($productIds);

            return $products->through(fn (Product $product): array => ShopProduct::card($product, $shopPrices));
        });
    }
}
