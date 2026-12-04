<?php

namespace App\Data;

use Illuminate\Http\UploadedFile;

readonly class ProductData
{
    /**
     * @param  list<string>  $keptImages  Paths of already stored images to keep, in order.
     * @param  list<UploadedFile>  $newImages  Images uploaded with this request.
     * @param  list<ProductPriceData>  $prices  New prices, at most one per currency.
     * @param  list<ProductStockData>  $stocks  Stock to set, at most one per place.
     */
    public function __construct(
        public ?int $defaultCategoryId,
        public string $name,
        public string $sku,
        public string $slug,
        public ?string $shortDescription,
        public ?string $description,
        public bool $isPromotion,
        public bool $isFeatured,
        public bool $isInSlider,
        public array $keptImages,
        public array $newImages,
        public array $prices,
        public array $stocks,
    ) {
        //
    }
}
