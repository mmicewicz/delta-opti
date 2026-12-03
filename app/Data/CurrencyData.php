<?php

namespace App\Data;

readonly class CurrencyData
{
    public function __construct(
        public string $code,
        public string $name,
        public string $symbol,
        public bool $isActive,
        public bool $isDefault,
    ) {
        //
    }
}
