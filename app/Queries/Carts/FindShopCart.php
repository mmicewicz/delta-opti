<?php

namespace App\Queries\Carts;

use App\Models\Cart;

class FindShopCart
{
    /**
     * Get the cart of the given session when it holds at least one
     * product, or null when there is nothing to order.
     */
    public function handle(string $sessionId): ?Cart
    {
        return Cart::query()
            ->where('session_id', $sessionId)
            ->whereHas('items')
            ->first();
    }
}
