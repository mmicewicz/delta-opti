<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Currency;
use App\Models\Place;
use App\Models\Product;
use App\Models\ProductPrice;
use App\Models\ProductStock;
use App\Models\Tax;
use App\Services\PricingService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class ProductSeeder extends Seeder
{
    /**
     * The file with the demo products, grouped by category slug. Names,
     * descriptions and image URLs come from the pazhanir/product-images
     * dataset; the images are served from its GitHub Pages site, so they
     * work without storing any file.
     */
    private const string PRODUCTS_FILE = 'data/products.json';

    /**
     * The lowest and highest gross price, in whole złoty.
     */
    private const int MIN_GROSS = 50;

    private const int MAX_GROSS = 800;

    /**
     * The VAT rate of every demo product: the standard Polish rate.
     */
    private const int TAX_RATE = 23;

    /**
     * Seed the demo products in their categories (more of them than fit on
     * one category page, so the pagination shows), each with a whole-złoty
     * gross price at 23% VAT in the default currency and some stock in
     * every place.
     * Prices in other currencies are left to the admin, who can calculate
     * them from the NBP rates in the product form.
     */
    public function run(): void
    {
        $places = Place::all();
        $tax = Tax::firstOrCreate(['rate' => self::TAX_RATE], ['name' => self::TAX_RATE.'%']);
        $currency = Currency::query()->where('is_default', true)->first() ?? Currency::factory()->default()->create();

        /** @var array<string, list<array{name: string, short_description: string, description: string, images: list<string>}>> $productsByCategory */
        $productsByCategory = File::json(database_path(self::PRODUCTS_FILE));

        foreach ($productsByCategory as $categorySlug => $products) {
            $category = Category::query()->where('slug', $categorySlug)->first();

            foreach ($products as $attributes) {
                $product = Product::factory()->create([
                    ...$attributes,
                    'default_category_id' => $category?->id,
                    'slug' => fn (array $product): string => Str::slug("{$product['name']} {$product['sku']}"),
                ]);

                $gross = random_int(self::MIN_GROSS, self::MAX_GROSS) * 100;

                ProductPrice::factory()->create([
                    'product_id' => $product->id,
                    'currency_id' => $currency->id,
                    'tax_id' => $tax->id,
                    'tax_rate' => $tax->rate,
                    'net' => app(PricingService::class)->netFromGross($gross, $tax->rate),
                    'gross' => $gross,
                ]);

                foreach ($places as $place) {
                    ProductStock::factory()->create([
                        'product_id' => $product->id,
                        'place_id' => $place->id,
                    ]);
                }
            }
        }
    }
}
