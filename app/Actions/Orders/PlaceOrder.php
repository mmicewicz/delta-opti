<?php

namespace App\Actions\Orders;

use App\Actions\Carts\PayForCart;
use App\Data\OrderBuyerData;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Order;
use App\Models\Product;
use App\Queries\ProductStocks\ListAvailableUnits;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PlaceOrder
{
    public function __construct(
        private readonly ListAvailableUnits $listAvailableUnits,
        private readonly PayForCart $payForCart,
        private readonly CreateOrderFromCart $createOrderFromCart,
        private readonly FulfilOrderAutomatically $fulfilOrderAutomatically,
    ) {}

    /**
     * Check the cart out: make sure its units are still free, take the
     * payment and make the order from the paid cart, all at once. The
     * cart's reservation may have run out while the buyer filled in the
     * checkout, so the units are counted again, with the cart's products
     * locked, before anything is paid. The reservation passes from the cart
     * to the order within the same transaction, so no other buyer can take
     * the units in between. The order is then fulfilled right away, the
     * places it is sent from chosen automatically (see
     * FulfilOrderAutomatically); only when the places hold too few units
     * does it wait for a worker.
     *
     * @throws ValidationException when the cart was paid already, or holds more units than are free.
     */
    public function handle(Cart $cart, OrderBuyerData $buyer): Order
    {
        return DB::transaction(function () use ($cart, $buyer): Order {
            /** @var list<int> $productIds */
            $productIds = CartItem::query()->where('cart_id', $cart->id)->lockForUpdate()->pluck('product_id')->all();
            Product::lockForStockChange($productIds);

            $cart = Cart::query()->with('items.product')->lockForUpdate()->findOrFail($cart->id);

            if ($cart->isPaid()) {
                throw ValidationException::withMessages(['cart' => __('This cart has been paid already.')]);
            }

            $available = $this->listAvailableUnits->handle($productIds, $cart->id);

            foreach ($cart->items as $item) {
                $free = $available->get($item->product_id, 0);

                if ($item->quantity > $free) {
                    throw ValidationException::withMessages(['cart' => $free > 0
                        ? __('Only :count units of :name are available now. Change the quantity in the cart.', ['count' => $free, 'name' => $item->product->name])
                        : __(':name is no longer available. Remove it from the cart.', ['name' => $item->product->name])]);
                }
            }

            $this->payForCart->handle($cart);

            $order = $this->createOrderFromCart->handle($cart, $buyer);
            $this->fulfilOrderAutomatically->handle($order);

            return $order->refresh();
        }, attempts: 3);
    }
}
