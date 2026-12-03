<?php

namespace App\Queries\Products;

use App\Models\Product;
use Illuminate\Pagination\LengthAwarePaginator;

class ListProducts
{
    /**
     * Get a page of products, optionally filtered by name or SKU, shaped
     * for the admin listing. Prices are not part of it: they change on
     * their own and are read by a separate query.
     *
     * @return LengthAwarePaginator<int, array{id: int, defaultCategoryId: int|null, name: string, sku: string, slug: string, shortDescription: string|null, description: string|null, images: list<array{path: string, url: string}>, isPromotion: bool, isFeatured: bool}>
     */
    public function handle(?string $search = null, int $perPage = 15): LengthAwarePaginator
    {
        return Product::query()
            ->when($search, fn ($query, string $search) => $query->whereAny(
                ['name', 'sku'],
                'like',
                '%'.addcslashes($search, '\\%_').'%',
            ))
            ->orderBy('name')
            ->orderBy('id')
            ->paginate($perPage)
            ->withQueryString()
            ->through(fn (Product $product): array => [
                'id' => $product->id,
                'defaultCategoryId' => $product->default_category_id,
                'name' => $product->name,
                'sku' => $product->sku,
                'slug' => $product->slug,
                'shortDescription' => $product->short_description,
                'description' => $product->description,
                'images' => $product->imagesWithUrls(),
                'isPromotion' => $product->is_promotion,
                'isFeatured' => $product->is_featured,
            ]);
    }
}
