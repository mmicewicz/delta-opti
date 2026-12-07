<?php

namespace App\Data;

readonly class PlaceData
{
    public function __construct(
        public string $name,
        public string $address,
        public string $city,
        public string $postalCode,
        public string $country,
        public ?string $phone,
        public ?string $email,
        public bool $isDefault,
    ) {
        //
    }
}
