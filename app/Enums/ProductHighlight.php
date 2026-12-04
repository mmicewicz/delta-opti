<?php

namespace App\Enums;

/**
 * Where the shop home page highlights a product, each set by its own flag
 * on the product.
 */
enum ProductHighlight
{
    case Slider;
    case Promotion;
    case HomePage;

    /**
     * Get the products table column that marks a product for this place.
     */
    public function column(): string
    {
        return match ($this) {
            self::Slider => 'is_in_slider',
            self::Promotion => 'is_promotion',
            self::HomePage => 'is_featured',
        };
    }
}
