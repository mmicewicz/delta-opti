<?php

namespace App\Queries\Orders;

use App\Models\Order;

class CountOrdersAwaitingFulfilment
{
    /**
     * Count the orders a worker still has to fulfil.
     */
    public function handle(): int
    {
        return Order::query()->awaitingFulfilment()->count();
    }
}
