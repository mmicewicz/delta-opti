<?php

namespace App\Actions\Orders;

use App\Enums\OrderStatus;
use App\Models\Order;

class UpdateOrderStatus
{
    /**
     * Set the status of the given order by hand.
     */
    public function handle(Order $order, OrderStatus $status): void
    {
        $order->update(['status' => $status]);
    }
}
