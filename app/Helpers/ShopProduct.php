<?php

namespace App\Helpers;

use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class ShopProduct
{
    /**
     * Narrow a product query to what the shop sells: products with a price
     * in at least one currency, in an active category. A product without an
     * active category has no address in the shop.
     *
     * @param  Builder<Product>  $query
     * @return Builder<Product>
     */
    public static function forSale(Builder $query): Builder
    {
        return $query
            ->with('defaultCategory:id,slug')
            ->whereHas('prices')
            ->whereHas('defaultCategory', fn (Builder $query) => $query->where('is_active', true));
    }

    /**
     * Shape a product for a shop product card, with its price in every
     * active currency; the page shows the one the buyer chose.
     *
     * @param  Collection<int, list<array{currencyId: int, taxRate: int, net: int, gross: int, isConverted: bool}>>  $shopPrices
     * @return array{id: int, name: string, slug: string, categorySlug: string|null, shortDescription: string|null, imageUrl: string|null, isPromotion: bool, prices: list<array{currencyId: int, taxRate: int, net: int, gross: int, isConverted: bool}>}
     */
    public static function card(Product $product, Collection $shopPrices): array
    {
        return [
            'id' => $product->id,
            'name' => $product->name,
            'slug' => $product->slug,
            'categorySlug' => $product->defaultCategory?->slug,
            'shortDescription' => $product->short_description,
            'imageUrl' => $product->imagesWithUrls()[0]['url'] ?? null,
            'isPromotion' => $product->is_promotion,
            'prices' => $shopPrices->get($product->id, []),
        ];
    }
}
