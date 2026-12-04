<?php

namespace App\Actions\Carts;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Product;
use Illuminate\Support\Facades\DB;

class AddProductToCart
{
    /**
     * Add units of a product to the session's cart, creating the cart on
     * the first product. The cart follows the currency the buyer sees
     * prices in; a product already in the cart gets more units.
     */
    public function handle(string $sessionId, int $currencyId, Product $product, int $quantity): CartItem
    {
        return DB::transaction(function () use ($sessionId, $currencyId, $product, $quantity): CartItem {
            $cart = Cart::query()->updateOrCreate(
                ['session_id' => $sessionId],
                ['currency_id' => $currencyId],
            );

            $item = $cart->items()->lockForUpdate()->firstOrNew(['product_id' => $product->id], ['quantity' => 0]);
            $item->quantity += $quantity;
            $item->save();

            return $item;
        });
    }
}
