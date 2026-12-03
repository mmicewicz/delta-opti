<?php

namespace App\Data;

readonly class ProductPriceData
{
    /**
     * Amounts are whole numbers in the currency's minor unit (grosze).
     */
    public function __construct(
        public int $currencyId,
        public int $taxId,
        public int $net,
        public int $gross,
    ) {
        //
    }
}
