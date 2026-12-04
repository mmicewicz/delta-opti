<?php

namespace App\Queries\Products;

use App\Helpers\ShopProduct;
use App\Models\Category;
use App\Models\Product;
use App\Queries\ProductPrices\ListCurrentProductPrices;
use Illuminate\Pagination\LengthAwarePaginator;

class ListCategoryProducts
{
    public function __construct(
        private readonly ListCurrentProductPrices $listCurrentProductPrices,
    ) {}

    /**
     * Get a page of the products of a category that are for sale in the
     * given currency, newest first, shaped for the shop product cards.
     *
     * @return LengthAwarePaginator<int, array{id: int, name: string, slug: string, categorySlug: string|null, shortDescription: string|null, imageUrl: string|null, isPromotion: bool, price: array{taxRate: int, net: int, gross: int}|null}>
     */
    public function handle(Category $category, ?int $currencyId, int $perPage = 12): LengthAwarePaginator
    {
        $products = ShopProduct::forSale(Product::query(), $currencyId ?? 0)
            ->where('default_category_id', $category->id)
            ->latest('id')
            ->paginate($perPage)
            ->withQueryString();

        /** @var list<int> $productIds */
        $productIds = array_map(fn (Product $product): int => $product->id, $products->items());
        $currentPrices = $this->listCurrentProductPrices->handle($productIds);

        return $products->through(fn (Product $product): array => ShopProduct::card($product, $currentPrices, $currencyId));
    }
}
