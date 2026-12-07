<?php

namespace App\Listeners;

use App\Actions\Orders\ReturnOrderToStock;
use App\Events\OrderCancelled;

class ReturnCancelledOrderToStock
{
    public function __construct(
        private readonly ReturnOrderToStock $returnOrderToStock,
    ) {}

    /**
     * Put the units a cancelled order was sent with back into stock. It
     * runs within the transaction that cancelled the order, so the status
     * and the stock change together.
     */
    public function handle(OrderCancelled $event): void
    {
        $this->returnOrderToStock->handle($event->order);
    }
}
