<?php

namespace App\Events;

use App\Models\Order;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * An order was cancelled by hand.
 */
class OrderCancelled
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public Order $order,
    ) {}
}
