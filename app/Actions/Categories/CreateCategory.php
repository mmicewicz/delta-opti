<?php

namespace App\Actions\Categories;

use App\Data\CategoryData;
use App\Enums\CacheTag;
use App\Models\Category;

class CreateCategory
{
    /**
     * Create a new category and flush everything cached with categories.
     */
    public function handle(CategoryData $data): Category
    {
        $category = Category::create([
            'name' => $data->name,
            'slug' => $data->slug,
            'is_active' => $data->isActive,
        ]);

        CacheTag::Categories->flush();

        return $category;
    }
}
