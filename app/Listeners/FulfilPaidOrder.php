<?php

namespace App\Listeners;

use App\Actions\Orders\FulfilOrderAutomatically;
use App\Events\OrderPaid;
use Illuminate\Contracts\Events\ShouldHandleEventsAfterCommit;

class FulfilPaidOrder implements ShouldHandleEventsAfterCommit
{
    public function __construct(
        private readonly FulfilOrderAutomatically $fulfilOrderAutomatically,
    ) {}

    /**
     * Send a paid order's products from the places chosen automatically.
     * It runs once the transaction that paid the order has committed, so
     * the order's items are all there.
     */
    public function handle(OrderPaid $event): void
    {
        $this->fulfilOrderAutomatically->handle($event->order);
    }
}
