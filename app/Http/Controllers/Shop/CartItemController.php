<?php

namespace App\Http\Controllers\Shop;

use App\Actions\Carts\AddProductToCart;
use App\Http\Controllers\Controller;
use App\Http\Requests\Shop\AddToCartRequest;
use App\Models\CartItem;
use App\Models\Product;
use App\Queries\Currencies\FindShopCurrency;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;

class CartItemController extends Controller
{
    /**
     * Add a product to the buyer's cart.
     */
    public function store(AddToCartRequest $request, FindShopCurrency $findShopCurrency, AddProductToCart $addProductToCart): RedirectResponse
    {
        $currency = $findShopCurrency->handle($request->session());
        abort_if($currency === null, 404);

        $product = Product::query()->findOrFail($request->integer('product_id'));

        $addProductToCart->handle(
            $request->session()->getId(),
            $currency['id'],
            $product,
            $request->integer('quantity'),
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => __(':name added to the cart.', ['name' => $product->name])]);

        return back();
    }

    /**
     * Set the units of a product in the buyer's cart. The cart cannot hold
     * more units than all places have in stock together.
     */
    public function update(Request $request, Product $product): RedirectResponse
    {
        $item = $this->findCartItem($request, $product);
        $inStock = (int) $product->stocks()->sum('quantity');

        $validated = $request->validate([
            'quantity' => ['required', 'integer', 'min:1', 'max:'.max(1, $inStock)],
        ], [
            'quantity.max' => __('Only :count units of this product are in stock.', ['count' => $inStock]),
        ]);

        $item->update(['quantity' => $validated['quantity']]);

        return back();
    }

    /**
     * Take a product out of the buyer's cart.
     */
    public function destroy(Request $request, Product $product): RedirectResponse
    {
        $this->findCartItem($request, $product)->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __(':name removed from the cart.', ['name' => $product->name])]);

        return back();
    }

    /**
     * Find the product in the cart of the buyer's session.
     */
    private function findCartItem(Request $request, Product $product): CartItem
    {
        return CartItem::query()
            ->where('product_id', $product->id)
            ->whereHas('cart', fn (Builder $query) => $query->where('session_id', $request->session()->getId()))
            ->firstOrFail();
    }
}
