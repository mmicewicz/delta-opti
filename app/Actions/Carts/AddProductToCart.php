<?php

namespace App\Actions\Carts;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Product;
use App\Queries\ProductStocks\ListAvailableUnits;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AddProductToCart
{
    public function __construct(
        private readonly ListAvailableUnits $listAvailableUnits,
    ) {}

    /**
     * Add units of a product to the session's cart, creating the cart on
     * the first product. The cart follows the currency the buyer sees
     * prices in; a product already in the cart gets more units. The cart
     * cannot hold more units than are free to sell: the stock less what
     * other carts and unfulfilled orders reserve. The product is locked
     * while this is checked and written, so two buyers cannot both reserve
     * the last unit.
     *
     * @throws ValidationException when too few units are free.
     */
    public function handle(string $sessionId, int $currencyId, Product $product, int $quantity): CartItem
    {
        return DB::transaction(function () use ($sessionId, $currencyId, $product, $quantity): CartItem {
            Product::lockForStockChange([$product->id]);

            $cart = Cart::query()->updateOrCreate(
                ['session_id' => $sessionId],
                ['currency_id' => $currencyId],
            );

            $item = $cart->items()->firstOrNew(['product_id' => $product->id], ['quantity' => 0]);
            $free = $this->listAvailableUnits->handle([$product->id], $cart->id)->get($product->id, 0) - $item->quantity;

            if ($quantity > $free) {
                throw ValidationException::withMessages(['quantity' => $free > 0
                    ? __('Only :count more units of this product are available.', ['count' => $free])
                    : __('There are no more units of this product available.')]);
            }

            $item->quantity += $quantity;
            $item->save();

            return $item;
        }, attempts: 3);
    }
}
