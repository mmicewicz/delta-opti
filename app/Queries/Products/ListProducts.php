<?php

namespace App\Queries\Products;

use App\Data\SortData;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;

class ListProducts
{
    /**
     * Get a page of products, optionally filtered by name or SKU, shaped
     * for the admin listing. Prices are not part of it: they change on
     * their own and are read by a separate query. Products are sorted by
     * the requested column, or by name.
     *
     * @return LengthAwarePaginator<int, array{id: int, defaultCategoryId: int|null, name: string, sku: string, slug: string, shortDescription: string|null, description: string|null, images: list<array{path: string, url: string}>, isPromotion: bool, isFeatured: bool, isInSlider: bool}>
     */
    public function handle(?string $search = null, SortData $sort = new SortData, int $perPage = 15): LengthAwarePaginator
    {
        $sortColumn = [
            'name' => 'name',
            'sku' => 'sku',
            'defaultCategory' => Category::query()
                ->select('name')
                ->whereColumn('categories.id', 'products.default_category_id'),
        ][$sort->column ?? ''] ?? null;

        return Product::query()
            ->when($search, fn ($query, string $search) => $query->whereAny(
                ['name', 'sku'],
                'like',
                '%'.addcslashes($search, '\\%_').'%',
            ))
            ->when(
                $sortColumn,
                fn (Builder $query, string|Builder $column) => $query->orderBy($column, $sort->direction)->orderBy('id', $sort->direction),
                fn (Builder $query) => $query->orderBy('name')->orderBy('id'),
            )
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
                'isInSlider' => $product->is_in_slider,
            ]);
    }
}
