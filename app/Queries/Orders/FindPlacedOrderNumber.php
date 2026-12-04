<?php

namespace App\Queries\Orders;

use Illuminate\Contracts\Session\Session;

class FindPlacedOrderNumber
{
    /**
     * The session key holding the number of the order the buyer placed
     * last, shown on the thank-you page.
     */
    public const string SESSION_KEY = 'shop_placed_order_number';

    /**
     * Get the number of the order the buyer placed last, if any.
     */
    public function handle(Session $session): ?string
    {
        $orderNumber = $session->get(self::SESSION_KEY);

        return is_string($orderNumber) ? $orderNumber : null;
    }
}
