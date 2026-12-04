<?php

namespace App\Actions\Products;

use App\Actions\ProductPrices\PushProductPrices;
use App\Actions\ProductStocks\SaveProductStocks;
use App\Data\ProductData;
use App\Enums\CacheTag;
use App\Models\Product;
use Illuminate\Support\Facades\DB;

class CreateProduct
{
    public function __construct(
        private StoreProductImages $storeProductImages,
        private PushProductPrices $pushProductPrices,
        private SaveProductStocks $saveProductStocks,
    ) {}

    /**
     * Create a new product with its images, first prices and stock, and
     * flush everything cached with products.
     */
    public function handle(ProductData $data): Product
    {
        $images = $this->storeProductImages->handle($data->newImages);

        $product = DB::transaction(function () use ($data, $images): Product {
            $product = Product::create([
                'default_category_id' => $data->defaultCategoryId,
                'name' => $data->name,
                'sku' => $data->sku,
                'slug' => $data->slug,
                'short_description' => $data->shortDescription,
                'description' => $data->description,
                'images' => $images,
                'is_promotion' => $data->isPromotion,
                'is_featured' => $data->isFeatured,
                'is_in_slider' => $data->isInSlider,
            ]);

            $this->pushProductPrices->handle($product, $data->prices);
            $this->saveProductStocks->handle($product, $data->stocks);

            return $product;
        });

        CacheTag::Products->flush();

        return $product;
    }
}
