<?php

namespace App\Actions\Carts;

use App\Models\CartItem;
use App\Models\Product;
use App\Queries\ProductStocks\ListAvailableUnits;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class UpdateCartItemQuantity
{
    public function __construct(
        private readonly ListAvailableUnits $listAvailableUnits,
    ) {}

    /**
     * Set the units of a product reserved in a cart. The cart cannot hold
     * more units than are free to sell apart from its own reservation; the
     * product is locked while this is checked and written.
     *
     * @throws ValidationException when too few units are free.
     */
    public function handle(CartItem $item, int $quantity): CartItem
    {
        return DB::transaction(function () use ($item, $quantity): CartItem {
            Product::lockForStockChange([$item->product_id]);

            $free = $this->listAvailableUnits->handle([$item->product_id], $item->cart_id)->get($item->product_id, 0);

            if ($quantity > $free) {
                throw ValidationException::withMessages(['quantity' => __('Only :count units of this product are available.', ['count' => $free])]);
            }

            $item->update(['quantity' => $quantity]);

            return $item;
        }, attempts: 3);
    }
}
