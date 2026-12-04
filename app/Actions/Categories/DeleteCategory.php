<?php

namespace App\Actions\Categories;

use App\Enums\CacheTag;
use App\Models\Category;

class DeleteCategory
{
    /**
     * Delete the given category. Its products are kept, left without a
     * category. Everything cached with categories is flushed.
     */
    public function handle(Category $category): void
    {
        $category->delete();

        CacheTag::Categories->flush();
    }
}
