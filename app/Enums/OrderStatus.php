<?php

namespace App\Enums;

enum OrderStatus: string
{
    case Ordered = 'ordered';
    case Paid = 'paid';
    case Processing = 'processing';
    case Delivered = 'delivered';
    case Cancelled = 'cancelled';

    /**
     * Get the display label for the status.
     */
    public function label(): string
    {
        return match ($this) {
            self::Ordered => 'Ordered',
            self::Paid => 'Paid',
            self::Processing => 'Processing',
            self::Delivered => 'Delivered',
            self::Cancelled => 'Cancelled',
        };
    }
}
