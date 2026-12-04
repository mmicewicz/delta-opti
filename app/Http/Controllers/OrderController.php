<?php

namespace App\Http\Controllers;

use App\Actions\Orders\DeleteOrder;
use App\Actions\Orders\FulfilOrder;
use App\Actions\Orders\UpdateOrderStatus;
use App\Data\SortData;
use App\Enums\OrderStatus;
use App\Http\Requests\Orders\FulfilOrderRequest;
use App\Http\Requests\Orders\UpdateOrderStatusRequest;
use App\Models\Order;
use App\Queries\Orders\ListOrders;
use App\Queries\Orders\ShowOrder;
use App\Queries\Orders\ShowOrderFulfilment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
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
        $sort = SortData::fromRequest($request);

        return Inertia::render('admin/orders/Index', [
            'orders' => $listOrders->handle($search !== '' ? $search : null, $sort),
            'filters' => ['search' => $search, ...$sort->toFilters()],
            'statuses' => OrderStatus::options(),
        ]);
    }

    /**
     * Return the full order as JSON, so the listing can show its details
     * in a dialog without loading them for every row.
     */
    public function show(Order $order, ShowOrder $showOrder): JsonResponse
    {
        return response()->json($showOrder->handle($order));
    }

    /**
     * Return what a worker needs to fulfil the order as JSON: the ordered
     * products and the units every place holds, for the fulfilment dialog.
     */
    public function fulfilment(Order $order, ShowOrderFulfilment $showOrderFulfilment): JsonResponse
    {
        return response()->json($showOrderFulfilment->handle($order));
    }

    /**
     * Fulfil the order from the places the worker chose; the stock in
     * those places goes down.
     */
    public function fulfil(FulfilOrderRequest $request, Order $order, FulfilOrder $fulfilOrder): RedirectResponse
    {
        $fulfilOrder->handle($order, $request->toData());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Order fulfilled.')]);

        return back();
    }

    /**
     * Change the status of the specified order by hand.
     */
    public function updateStatus(UpdateOrderStatusRequest $request, Order $order, UpdateOrderStatus $updateOrderStatus): RedirectResponse
    {
        $updateOrderStatus->handle($order, $request->status());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Order status updated.')]);

        return back();
    }

    /**
     * Remove the specified order.
     */
    public function destroy(Order $order, DeleteOrder $deleteOrder): RedirectResponse
    {
        $deleteOrder->handle($order);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Order deleted.')]);

        return back();
    }
}
