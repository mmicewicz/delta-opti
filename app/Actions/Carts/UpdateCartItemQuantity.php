<?php

namespace App\Actions\Carts;

use App\Models\CartItem;

class UpdateCartItemQuantity
{
    /**
     * Set the units of a product reserved in a cart.
     */
    public function handle(CartItem $item, int $quantity): CartItem
    {
        $item->update(['quantity' => $quantity]);

        return $item;
    }
}
