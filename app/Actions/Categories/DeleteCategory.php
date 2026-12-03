<?php

namespace App\Actions\Categories;

use App\Models\Category;

class DeleteCategory
{
    /**
     * Delete the given category. Its products are kept, left without a
     * category.
     */
    public function handle(Category $category): void
    {
        $category->delete();
    }
}
