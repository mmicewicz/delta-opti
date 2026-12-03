<?php

namespace App\Actions\Orders;

use App\Models\Order;

class DeleteOrder
{
    /**
     * Delete the given order with its items.
     */
    public function handle(Order $order): void
    {
        $order->delete();
    }
}
