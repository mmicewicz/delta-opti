<?php

namespace App\Queries\Products;

use App\Helpers\ShopProduct;
use App\Models\Product;
use App\Queries\ProductPrices\ListCurrentProductPrices;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class ListShopProducts
{
    public function __construct(
        private readonly ListCurrentProductPrices $listCurrentProductPrices,
    ) {}

    /**
     * Get the newest products for sale in the given currency, shaped for
     * the shop product cards.
     *
     * @return Collection<int, array{id: int, name: string, slug: string, categorySlug: string|null, shortDescription: string|null, imageUrl: string|null, isPromotion: bool, price: array{taxRate: int, net: int, gross: int}|null}>
     */
    public function handle(?int $currencyId, int $limit, bool $promotionsOnly = false): Collection
    {
        if ($currencyId === null) {
            return collect();
        }

        $products = ShopProduct::forSale(Product::query(), $currencyId)
            ->when($promotionsOnly, fn (Builder $query) => $query->where('is_promotion', true))
            ->latest('id')
            ->limit($limit)
            ->get();

        /** @var list<int> $productIds */
        $productIds = $products->modelKeys();
        $currentPrices = $this->listCurrentProductPrices->handle($productIds);

        return $products->map(fn (Product $product): array => ShopProduct::card($product, $currentPrices, $currencyId));
    }
}
