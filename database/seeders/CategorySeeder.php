<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class CategorySeeder extends Seeder
{
    /**
     * Seed five main categories, all active. They match the demo products
     * in database/data/products.json.
     */
    public function run(): void
    {
        foreach (['Clothing', 'Footwear', 'Bags & Wallets', 'Jewelry', 'Home & Living'] as $name) {
            Category::firstOrCreate(
                ['slug' => Str::slug($name)],
                [
                    'name' => $name,
                    'is_active' => true,
                ]
            );
        }
    }
}
