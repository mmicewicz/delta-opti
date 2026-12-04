<?php

namespace App\Queries\Carts;

use App\Models\CartItem;
use Illuminate\Database\Eloquent\Builder;

class CountCartItems
{
    /**
     * Count the units in the cart of the given session, 0 when it has no
     * cart yet.
     */
    public function handle(string $sessionId): int
    {
        return (int) CartItem::query()
            ->whereHas('cart', fn (Builder $query) => $query->where('session_id', $sessionId)->whereNull('paid_at'))
            ->sum('quantity');
    }
}
