<?php

namespace App\Helpers;

use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class ShopProduct
{
    /**
     * Narrow a product query to what the shop sells in the given currency:
     * products with a price in it, in an active category. A product
     * without an active category has no address in the shop.
     *
     * @param  Builder<Product>  $query
     * @return Builder<Product>
     */
    public static function forSale(Builder $query, int $currencyId): Builder
    {
        return $query
            ->with('defaultCategory:id,slug')
            ->whereHas('prices', fn (Builder $query) => $query->where('currency_id', $currencyId))
            ->whereHas('defaultCategory', fn (Builder $query) => $query->where('is_active', true));
    }

    /**
     * Shape a product for a shop product card, with its current price in
     * the given currency, or a null price when it has none there.
     *
     * @param  Collection<int, list<array{currencyId: int, taxId: int|null, taxRate: int, net: int, gross: int, createdAt: string|null}>>  $currentPrices
     * @return array{id: int, name: string, slug: string, categorySlug: string|null, shortDescription: string|null, imageUrl: string|null, isPromotion: bool, price: array{taxRate: int, net: int, gross: int}|null}
     */
    public static function card(Product $product, Collection $currentPrices, ?int $currencyId): array
    {
        $price = collect($currentPrices->get($product->id, []))->firstWhere('currencyId', $currencyId);

        return [
            'id' => $product->id,
            'name' => $product->name,
            'slug' => $product->slug,
            'categorySlug' => $product->defaultCategory?->slug,
            'shortDescription' => $product->short_description,
            'imageUrl' => $product->imagesWithUrls()[0]['url'] ?? null,
            'isPromotion' => $product->is_promotion,
            'price' => $price === null ? null : [
                'taxRate' => $price['taxRate'],
                'net' => $price['net'],
                'gross' => $price['gross'],
            ],
        ];
    }
}
