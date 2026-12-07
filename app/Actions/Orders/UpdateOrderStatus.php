<?php

namespace App\Actions\Orders;

use App\Enums\OrderStatus;
use App\Models\Order;
use Illuminate\Support\Facades\DB;

class UpdateOrderStatus
{
    /**
     * Set the status of the given order by hand. What the new status sets
     * off (see OrderObserver) happens within the same transaction, so a
     * cancelled order gets its units back with the status or not at all; a
     * paid order is fulfilled once the transaction commits.
     */
    public function handle(Order $order, OrderStatus $status): void
    {
        DB::transaction(fn () => $order->update(['status' => $status]));
    }
}
