<?php

namespace App\Queries\Carts;

use App\Models\CartItem;
use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;

class FindCartItem
{
    /**
     * Get the product in the cart of the given session; a product that is
     * not in that cart is not found, so a buyer reaches only their own cart.
     */
    public function handle(string $sessionId, Product $product): CartItem
    {
        return CartItem::query()
            ->where('product_id', $product->id)
            ->whereHas('cart', fn (Builder $query) => $query->where('session_id', $sessionId)->whereNull('paid_at'))
            ->firstOrFail();
    }
}
