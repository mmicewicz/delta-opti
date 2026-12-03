<?php

namespace App\Actions\ProductStocks;

use App\Data\ProductStockData;
use App\Models\Product;
use App\Models\ProductStock;

class SaveProductStocks
{
    /**
     * Set how many units of the product are available in each given place.
     * Places left out keep their stock.
     *
     * @param  list<ProductStockData>  $stocks
     */
    public function handle(Product $product, array $stocks): void
    {
        if ($stocks === []) {
            return;
        }

        $now = now();

        ProductStock::query()->upsert(
            array_map(fn (ProductStockData $stock): array => [
                'product_id' => $product->id,
                'place_id' => $stock->placeId,
                'quantity' => $stock->quantity,
                'created_at' => $now,
                'updated_at' => $now,
            ], $stocks),
            ['product_id', 'place_id'],
            ['quantity', 'updated_at'],
        );
    }
}
