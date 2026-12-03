<?php

namespace App\Http\Controllers;

use App\Queries\Carts\ListCarts;
use Inertia\Inertia;
use Inertia\Response;

class CartController extends Controller
{
    /**
     * Display a listing of the carts.
     */
    public function index(ListCarts $listCarts): Response
    {
        return Inertia::render('admin/carts/Index', [
            'carts' => $listCarts->handle(),
        ]);
    }
}
