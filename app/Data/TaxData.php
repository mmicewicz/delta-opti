<?php

namespace App\Data;

readonly class TaxData
{
    public function __construct(
        public string $name,
        public int $rate,
    ) {
        //
    }
}
