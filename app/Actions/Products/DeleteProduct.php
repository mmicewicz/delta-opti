<?php

namespace App\Actions\Products;

use App\Enums\CacheTag;
use App\Models\Product;
use Illuminate\Support\Facades\Storage;

class DeleteProduct
{
    /**
     * Delete the given product with its price history and images, and
     * flush everything cached with products.
     */
    public function handle(Product $product): void
    {
        $images = Product::storedImages($product->images ?? []);

        $product->delete();

        CacheTag::Products->flush();

        Storage::disk(Product::IMAGES_DISK)->delete($images);
    }
}
