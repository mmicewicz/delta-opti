<?php

namespace App\Actions\Categories;

use App\Data\CategoryData;
use App\Models\Category;

class UpdateCategory
{
    /**
     * Update the given category.
     */
    public function handle(Category $category, CategoryData $data): Category
    {
        $category->update([
            'name' => $data->name,
            'slug' => $data->slug,
            'is_active' => $data->isActive,
        ]);

        return $category;
    }
}
