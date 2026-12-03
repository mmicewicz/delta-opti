<?php

namespace App\Actions\Products;

use App\Models\Product;
use Illuminate\Http\UploadedFile;
use RuntimeException;

class StoreProductImages
{
    /**
     * Store uploaded product images and return their paths on the disk.
     *
     * @param  list<UploadedFile>  $images
     * @return list<string>
     */
    public function handle(array $images): array
    {
        return array_map(function (UploadedFile $image): string {
            $path = $image->store(Product::IMAGES_DIRECTORY, Product::IMAGES_DISK);

            if ($path === false) {
                throw new RuntimeException("Could not store the product image [{$image->getClientOriginalName()}].");
            }

            return $path;
        }, $images);
    }
}
