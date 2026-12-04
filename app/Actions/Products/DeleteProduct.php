<?php

namespace App\Actions\Products;

use App\Models\Product;
use Illuminate\Support\Facades\Storage;

class DeleteProduct
{
    /**
     * Delete the given product with its price history and images.
     */
    public function handle(Product $product): void
    {
        $images = Product::storedImages($product->images ?? []);

        $product->delete();

        Storage::disk(Product::IMAGES_DISK)->delete($images);
    }
}
