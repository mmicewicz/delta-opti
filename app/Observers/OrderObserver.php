<?php

namespace App\Observers;

use App\Enums\OrderStatus;
use App\Events\OrderCancelled;
use App\Events\OrderPaid;
use App\Models\Order;

class OrderObserver
{
    /**
     * Announce an order created as paid, as one placed from a paid cart is.
     */
    public function created(Order $order): void
    {
        if ($order->status === OrderStatus::Paid) {
            OrderPaid::dispatch($order);
        }
    }

    /**
     * Announce the order becoming paid or cancelled.
     */
    public function updated(Order $order): void
    {
        if (! $order->wasChanged('status')) {
            return;
        }

        match ($order->status) {
            OrderStatus::Paid => OrderPaid::dispatch($order),
            OrderStatus::Cancelled => OrderCancelled::dispatch($order),
            default => null,
        };
    }
}
