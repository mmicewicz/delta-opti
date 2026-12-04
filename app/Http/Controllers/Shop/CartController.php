<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Queries\Carts\ShowShopCart;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CartController extends Controller
{
    /**
     * Display the buyer's cart.
     */
    public function show(Request $request, ShowShopCart $showShopCart): Response
    {
        return Inertia::render('shop/Cart', [
            'items' => $showShopCart->handle($request->session()->getId()),
        ]);
    }
}
