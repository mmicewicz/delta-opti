<?php

namespace App\Helpers;

use App\Enums\CacheKey;
use App\Models\Product;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;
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

    /**
     * Get the current page of product cards from the cache, or paginate and
     * store it. The cache keeps the cards and the total as plain arrays, so
     * the paginator is rebuilt for the current request.
     *
     * @template TCard of array<string, mixed>
     *
     * @param  list<int|string>  $keyParts
     * @param  Closure(): LengthAwarePaginator<int, TCard>  $paginate
     * @return LengthAwarePaginator<int, TCard>
     */
    public static function cachedPage(CacheKey $cacheKey, array $keyParts, int $perPage, Closure $paginate): LengthAwarePaginator
    {
        $page = Paginator::resolveCurrentPage();

        /** @var array{items: list<TCard>, total: int} $cached */
        $cached = $cacheKey->remember(function () use ($paginate): array {
            $products = $paginate();

            return ['items' => $products->items(), 'total' => $products->total()];
        }, [...$keyParts, $perPage, $page]);

        return (new LengthAwarePaginator($cached['items'], $cached['total'], $perPage, $page, [
            'path' => Paginator::resolveCurrentPath(),
        ]))->withQueryString();
    }
}
