<?php

namespace App\Data;

readonly class OrderShipmentData
{
    public function __construct(
        public int $orderItemId,
        public int $placeId,
        public int $quantity,
    ) {
        //
    }
}
