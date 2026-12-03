<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Currency;
use App\Models\Place;
use App\Models\Product;
use App\Models\ProductPrice;
use App\Models\ProductStock;
use App\Models\Tax;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    /**
     * Seed 30 random products, each in a random category, with a price in
     * the default currency and some stock in every place. Prices in other
     * currencies are left to the admin, who can calculate them from the NBP
     * rates in the product form.
     */
    public function run(): void
    {
        $places = Place::all();
        $taxes = Tax::all();
        $categories = Category::all();
        $currency = Currency::query()->where('is_default', true)->first() ?? Currency::factory()->default()->create();

        Product::factory(30)
            ->state(fn (): array => ['default_category_id' => $categories->isNotEmpty() ? $categories->random()->id : null])
            ->create()
            ->each(function (Product $product) use ($places, $taxes, $currency): void {
                $tax = $taxes->isNotEmpty() ? $taxes->random() : Tax::factory()->create();

                ProductPrice::factory()->create([
                    'product_id' => $product->id,
                    'currency_id' => $currency->id,
                    'tax_id' => $tax->id,
                ]);

                foreach ($places as $place) {
                    ProductStock::factory()->create([
                        'product_id' => $product->id,
                        'place_id' => $place->id,
                    ]);
                }
            });
    }
}
