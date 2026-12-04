<?php

namespace App\Actions\Carts;

use App\Models\Cart;

class PayForCart
{
    /**
     * Mark the cart as paid. The shop has no payment gateway yet, so the
     * payment is taken to succeed as soon as the buyer confirms it; a
     * gateway would call this from its confirmation instead. A paid cart no
     * longer reserves its products: the order made from it does.
     */
    public function handle(Cart $cart): void
    {
        $cart->update(['paid_at' => now()]);
    }
}
