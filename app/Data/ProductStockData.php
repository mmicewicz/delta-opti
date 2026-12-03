<?php

namespace App\Data;

readonly class ProductStockData
{
    public function __construct(
        public int $placeId,
        public int $quantity,
    ) {
        //
    }
}
