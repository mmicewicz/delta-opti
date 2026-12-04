<?php

namespace App\Http\Controllers;

use App\Actions\Carts\DeleteCart;
use App\Data\SortData;
use App\Models\Cart;
use App\Queries\Carts\ListCarts;
use App\Queries\Carts\ShowCart;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CartController extends Controller
{
    /**
     * Display a listing of the carts.
     */
    public function index(Request $request, ListCarts $listCarts): Response
    {
        $sort = SortData::fromRequest($request);

        return Inertia::render('admin/carts/Index', [
            'carts' => $listCarts->handle($sort),
            'filters' => $sort->toFilters(),
        ]);
    }

    /**
     * Return the full cart as JSON, so the listing can show its details
     * in a dialog without loading them for every row.
     */
    public function show(Cart $cart, ShowCart $showCart): JsonResponse
    {
        return response()->json($showCart->handle($cart));
    }

    /**
     * Remove the specified cart.
     */
    public function destroy(Cart $cart, DeleteCart $deleteCart): RedirectResponse
    {
        $deleteCart->handle($cart);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Cart deleted.')]);

        return back();
    }
}
