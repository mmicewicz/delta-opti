<?php

namespace App\Data;

readonly class PaymentMethodData
{
    public function __construct(
        public string $name,
        public string $logoUrl,
        public bool $isActive,
    ) {
        //
    }
}
