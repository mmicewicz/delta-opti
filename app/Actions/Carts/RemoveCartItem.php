<?php

namespace App\Actions\Carts;

use App\Models\CartItem;

class RemoveCartItem
{
    /**
     * Take a product out of its cart.
     */
    public function handle(CartItem $item): void
    {
        $item->delete();
    }
}
