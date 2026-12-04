<?php

namespace App\Http\Controllers\Shop;

use App\Actions\Carts\AddProductToCart;
use App\Http\Controllers\Controller;
use App\Http\Requests\Shop\AddToCartRequest;
use App\Models\Product;
use App\Queries\Currencies\FindShopCurrency;
use Illuminate\Http\RedirectResponse;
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
}
