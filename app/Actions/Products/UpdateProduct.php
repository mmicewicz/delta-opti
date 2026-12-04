<?php

namespace App\Actions\Products;

use App\Actions\ProductPrices\PushProductPrices;
use App\Actions\ProductStocks\SaveProductStocks;
use App\Data\ProductData;
use App\Enums\CacheTag;
use App\Models\Product;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class UpdateProduct
{
    public function __construct(
        private StoreProductImages $storeProductImages,
        private PushProductPrices $pushProductPrices,
        private SaveProductStocks $saveProductStocks,
    ) {}

    /**
     * Update the given product, its images and stock, push any changed
     * prices and flush everything cached with products.
     */
    public function handle(Product $product, ProductData $data): Product
    {
        $newImages = $this->storeProductImages->handle($data->newImages);

        $removedImages = Product::storedImages(array_diff($product->images ?? [], $data->keptImages));

        DB::transaction(function () use ($product, $data, $newImages): void {
            $product->update([
                'default_category_id' => $data->defaultCategoryId,
                'name' => $data->name,
                'sku' => $data->sku,
                'slug' => $data->slug,
                'short_description' => $data->shortDescription,
                'description' => $data->description,
                'images' => [...$data->keptImages, ...$newImages],
                'is_promotion' => $data->isPromotion,
                'is_featured' => $data->isFeatured,
                'is_in_slider' => $data->isInSlider,
            ]);

            $this->pushProductPrices->handle($product, $data->prices);
            $this->saveProductStocks->handle($product, $data->stocks);
        });

        CacheTag::Products->flush();

        Storage::disk(Product::IMAGES_DISK)->delete($removedImages);

        return $product;
    }
}
