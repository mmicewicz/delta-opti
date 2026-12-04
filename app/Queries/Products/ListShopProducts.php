<?php

namespace App\Queries\Products;

use App\Enums\CacheKey;
use App\Enums\ProductHighlight;
use App\Helpers\ShopProduct;
use App\Models\Product;
use App\Queries\ProductPrices\ListShopProductPrices;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class ListShopProducts
{
    public function __construct(
        private readonly ListShopProductPrices $listShopProductPrices,
    ) {}

    /**
     * Get the newest products for sale, shaped for the shop product cards;
     * with a highlight, only the products marked for it.
     *
     * @return Collection<int, array{id: int, name: string, slug: string, categorySlug: string|null, shortDescription: string|null, imageUrl: string|null, isPromotion: bool, prices: list<array{currencyId: int, taxRate: int, net: int, gross: int, isConverted: bool}>}>
     */
    public function handle(int $limit, ?ProductHighlight $highlight = null): Collection
    {
        return collect(CacheKey::HighlightedProducts->remember(function () use ($limit, $highlight): array {
            $products = ShopProduct::forSale(Product::query())
                ->when($highlight, fn (Builder $query, ProductHighlight $highlight) => $query->where($highlight->column(), true))
                ->latest('id')
                ->limit($limit)
                ->get();

            /** @var list<int> $productIds */
            $productIds = $products->modelKeys();
            $shopPrices = $this->listShopProductPrices->handle($productIds);

            return $products->map(fn (Product $product): array => ShopProduct::card($product, $shopPrices))->all();
        }, [$highlight->name ?? 'all', $limit]));
    }
}
