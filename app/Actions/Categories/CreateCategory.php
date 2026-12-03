<?php

namespace App\Actions\Categories;

use App\Data\CategoryData;
use App\Models\Category;

class CreateCategory
{
    /**
     * Create a new category.
     */
    public function handle(CategoryData $data): Category
    {
        return Category::create([
            'name' => $data->name,
            'slug' => $data->slug,
            'is_active' => $data->isActive,
        ]);
    }
}
