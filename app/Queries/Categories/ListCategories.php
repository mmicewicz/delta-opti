<?php

namespace App\Queries\Categories;

use App\Models\Category;
use Illuminate\Support\Collection;

class ListCategories
{
    /**
     * Get all categories ordered by name, shaped for the admin listing.
     *
     * @return Collection<int, array{id: int, name: string, slug: string, isActive: bool, productsCount: int}>
     */
    public function handle(): Collection
    {
        return Category::query()
            ->withCount('defaultProducts as products_count')
            ->orderBy('name')
            ->get()
            ->map(fn (Category $category): array => [
                'id' => $category->id,
                'name' => $category->name,
                'slug' => $category->slug,
                'isActive' => $category->is_active,
                'productsCount' => (int) $category->getAttribute('products_count'),
            ]);
    }
}
