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
     * Get the newest products that can be bought in the given currency,
     * shaped for the shop product cards. Products without a price in that
     * currency are not for sale there, so they are left out.
     *
     * @return Collection<int, array{id: int, name: string, slug: string, shortDescription: string|null, imageUrl: string|null, isPromotion: bool, price: array{taxRate: int, net: int, gross: int}|null}>
     */
    public function handle(?int $currencyId, int $limit, bool $promotionsOnly = false, ?int $categoryId = null): Collection
    {
        if ($currencyId === null) {
            return collect();
        }

        $products = Product::query()
            ->whereHas('prices', fn (Builder $query) => $query->where('currency_id', $currencyId))
            ->when($promotionsOnly, fn (Builder $query) => $query->where('is_promotion', true))
            ->when($categoryId, fn (Builder $query, int $categoryId) => $query->where('default_category_id', $categoryId))
            ->latest('id')
            ->limit($limit)
            ->get();

        /** @var list<int> $productIds */
        $productIds = $products->modelKeys();
        $currentPrices = $this->listCurrentProductPrices->handle($productIds);

        return $products->map(fn (Product $product): array => ShopProduct::card($product, $currentPrices, $currencyId));
    }
}
