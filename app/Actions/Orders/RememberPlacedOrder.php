<?php

namespace App\Actions\Orders;

use App\Models\Order;
use App\Queries\Orders\FindPlacedOrderNumber;
use Illuminate\Contracts\Session\Session;

class RememberPlacedOrder
{
    /**
     * Give the buyer a new session id, so the paid cart stays with the
     * order and their next product starts a new cart, and remember the
     * order's number for the thank-you page.
     */
    public function handle(Session $session, Order $order): void
    {
        $session->regenerate();
        $session->put(FindPlacedOrderNumber::SESSION_KEY, $order->number);
    }
}
