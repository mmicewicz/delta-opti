<?php

namespace App\Actions\Categories;

use App\Data\CategoryData;
use App\Enums\CacheTag;
use App\Models\Category;

class UpdateCategory
{
    /**
     * Update the given category and flush everything cached with
     * categories, the product lists and pages included.
     */
    public function handle(Category $category, CategoryData $data): Category
    {
        $category->update([
            'name' => $data->name,
            'slug' => $data->slug,
            'is_active' => $data->isActive,
        ]);

        CacheTag::Categories->flush();

        return $category;
    }
}
