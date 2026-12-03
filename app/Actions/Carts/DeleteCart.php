<?php

namespace App\Actions\Carts;

use App\Models\Cart;

class DeleteCart
{
    /**
     * Delete the given cart with its reserved products.
     */
    public function handle(Cart $cart): void
    {
        $cart->delete();
    }
}
