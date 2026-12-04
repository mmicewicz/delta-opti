<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Queries\Products\ListCategoryProducts;
use Inertia\Inertia;
use Inertia\Response;

class CategoryController extends Controller
{
    /**
     * Display a page of the products of an active category.
     */
    public function show(Category $category, ListCategoryProducts $listCategoryProducts): Response
    {
        abort_unless($category->is_active, 404);

        return Inertia::render('shop/categories/Show', [
            'category' => [
                'name' => $category->name,
                'slug' => $category->slug,
            ],
            'products' => $listCategoryProducts->handle($category),
        ]);
    }
}
