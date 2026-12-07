<?php

namespace App\Actions\Orders;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderItemShipment;
use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class ReturnOrderToStock
{
    /**
     * Put every unit the order was sent with back into the stock of the
     * place it was sent from. An order not fulfilled yet was sent with
     * nothing, so nothing changes; a shipment whose product or place no
     * longer exists has nowhere to go back to. The products are locked
     * while their stock changes.
     */
    public function handle(Order $order): void
    {
        DB::transaction(function () use ($order): void {
            /** @var list<int> $productIds */
            $productIds = OrderItem::query()->where('order_id', $order->id)->whereNotNull('product_id')->pluck('product_id')->all();
            Product::lockForStockChange($productIds);

            OrderItemShipment::query()
                ->whereHas('orderItem', fn (Builder $query) => $query->where('order_id', $order->id))
                ->whereNotNull('place_id')
                ->with('orderItem.product')
                ->get()
                ->each(fn (OrderItemShipment $shipment) => $shipment->orderItem->product?->returnToStock($shipment->place_id, $shipment->quantity));
        });
    }
}
