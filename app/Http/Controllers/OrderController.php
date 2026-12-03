<?php

namespace App\Http\Controllers;

use App\Queries\Orders\ListOrders;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class OrderController extends Controller
{
    /**
     * Display a listing of the orders.
     */
    public function index(Request $request, ListOrders $listOrders): Response
    {
        $search = $request->string('search')->trim()->toString();

        return Inertia::render('admin/orders/Index', [
            'orders' => $listOrders->handle($search !== '' ? $search : null),
            'filters' => ['search' => $search],
        ]);
    }
}
