<?php

namespace App\Queries\Categories;

use App\Enums\CacheKey;
use App\Models\Category;
use Illuminate\Support\Collection;

class ListShopCategories
{
    /**
     * Get the active categories ordered by name, shaped for the shop
     * navigation.
     *
     * @return Collection<int, array{id: int, name: string, slug: string}>
     */
    public function handle(): Collection
    {
        return collect(CacheKey::ShopCategories->remember(fn (): array => Category::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get()
            ->map(fn (Category $category): array => [
                'id' => $category->id,
                'name' => $category->name,
                'slug' => $category->slug,
            ])
            ->all()));
    }
}
