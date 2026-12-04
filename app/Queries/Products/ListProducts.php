<?php

namespace App\Queries\Products;

use App\Data\SortData;
use App\Models\Category;
use App\Models\Currency;
use App\Models\Product;
use App\Models\ProductPrice;
use App\Models\ProductStock;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;

class ListProducts
{
    /**
     * Get a page of products, optionally filtered by name or SKU, shaped
     * for the admin listing. Prices are not part of it: they change on
     * their own and are read by a separate query. Products are sorted by
     * the requested column, or by name; the price sorts by the current
     * price in the default currency and the stock by the units across all
     * places.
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
            'netPrice' => $this->currentDefaultPrice('net'),
            'grossPrice' => $this->currentDefaultPrice('gross'),
            'stock' => ProductStock::query()
                ->selectRaw('coalesce(sum(quantity), 0)')
                ->whereColumn('product_stocks.product_id', 'products.id'),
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

    /**
     * Get the subquery reading an amount of a product's current price (the
     * latest one pushed) in the default currency, which the listing shows.
     *
     * @param  'net'|'gross'  $amount
     * @return Builder<ProductPrice>
     */
    private function currentDefaultPrice(string $amount): Builder
    {
        return ProductPrice::query()
            ->select($amount)
            ->whereColumn('product_prices.product_id', 'products.id')
            ->whereIn('currency_id', Currency::query()->select('id')->where('is_default', true))
            ->latest('id')
            ->limit(1);
    }
}
