<?php

namespace App\Http\Controllers\Shop;

use App\Actions\Carts\AddProductToCart;
use App\Actions\Carts\RemoveCartItem;
use App\Actions\Carts\UpdateCartItemQuantity;
use App\Http\Controllers\Controller;
use App\Http\Requests\Shop\AddToCartRequest;
use App\Http\Requests\Shop\UpdateCartItemRequest;
use App\Models\Product;
use App\Queries\Carts\FindCartItem;
use App\Queries\Currencies\FindShopCurrency;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;

class CartItemController extends Controller
{
    /**
     * Add a product to the buyer's cart. Products are added from any shop
     * page, so the buyer goes back to the page they added it on.
     */
    public function store(AddToCartRequest $request, FindShopCurrency $findShopCurrency, AddProductToCart $addProductToCart): RedirectResponse
    {
        $currency = $findShopCurrency->handle($request->session());
        abort_if($currency === null, 404);

        $product = $request->product();

        $addProductToCart->handle(
            $request->session()->getId(),
            $currency['id'],
            $product,
            $request->integer('quantity'),
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => __(':name added to the cart.', ['name' => $product->name])]);

        return back(fallback: route('home'));
    }

    /**
     * Set the units of a product in the buyer's cart.
     */
    public function update(UpdateCartItemRequest $request, Product $product, FindCartItem $findCartItem, UpdateCartItemQuantity $updateCartItemQuantity): RedirectResponse
    {
        $updateCartItemQuantity->handle(
            $findCartItem->handle($request->session()->getId(), $product),
            $request->integer('quantity'),
        );

        return to_route('cart.show');
    }

    /**
     * Take a product out of the buyer's cart.
     */
    public function destroy(Request $request, Product $product, FindCartItem $findCartItem, RemoveCartItem $removeCartItem): RedirectResponse
    {
        $removeCartItem->handle($findCartItem->handle($request->session()->getId(), $product));

        Inertia::flash('toast', ['type' => 'success', 'message' => __(':name removed from the cart.', ['name' => $product->name])]);

        return to_route('cart.show');
    }
}
