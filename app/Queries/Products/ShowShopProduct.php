<?php

namespace App\Queries\Products;

use App\Helpers\ShopProduct;
use App\Models\Product;
use App\Queries\ProductPrices\ListCurrentProductPrices;

class ShowShopProduct
{
    public function __construct(
        private readonly ListCurrentProductPrices $listCurrentProductPrices,
    ) {}

    /**
     * Get a product for its shop page: the card data with its current
     * price in the given currency, plus the description, all images, the
     * default category and the units in stock across all places.
     *
     * @return array{id: int, name: string, slug: string, categorySlug: string|null, shortDescription: string|null, imageUrl: string|null, isPromotion: bool, price: array{taxRate: int, net: int, gross: int}|null, sku: string, description: string|null, imageUrls: list<string>, category: array{name: string, slug: string}|null, stock: int}
     */
    public function handle(Product $product, ?int $currencyId): array
    {
        $product->loadMissing('defaultCategory');
        $currentPrices = $this->listCurrentProductPrices->handle([$product->id]);
        $category = $product->defaultCategory;

        return [
            ...ShopProduct::card($product, $currentPrices, $currencyId),
            'sku' => $product->sku,
            'description' => $product->description,
            'imageUrls' => array_column($product->imagesWithUrls(), 'url'),
            'category' => $category === null ? null : [
                'name' => $category->name,
                'slug' => $category->slug,
            ],
            'stock' => (int) $product->stocks()->sum('quantity'),
        ];
    }
}
