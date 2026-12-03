<?php

namespace App\Data;

readonly class CategoryData
{
    public function __construct(
        public string $name,
        public string $slug,
        public bool $isActive,
    ) {
        //
    }
}
