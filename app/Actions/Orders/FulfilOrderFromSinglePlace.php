<?php

namespace App\Actions\Orders;

use App\Data\OrderShipmentData;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\ProductStock;

class FulfilOrderFromSinglePlace
{
    public function __construct(
        private readonly FulfilOrder $fulfilOrder,
    ) {}

    /**
     * Fulfil the order without a worker when there is nothing to choose:
     * every ordered product is held in only one place, and that place has
     * all the units ordered. The order is then sent as if it were bought in
     * that shop. When any product is held in more places, or the only place
     * holding it has too few units, the order is left for a worker. Call it
     * within the transaction that locked the order's products.
     *
     * @return bool whether the order was fulfilled.
     */
    public function handle(Order $order): bool
    {
        $items = $order->items()->whereNotNull('product_id')->get();

        if ($items->isEmpty()) {
            return false;
        }

        $placesHolding = ProductStock::query()
            ->whereIn('product_id', $items->pluck('product_id'))
            ->where('quantity', '>', 0)
            ->get(['product_id', 'place_id', 'quantity'])
            ->groupBy('product_id');

        $shipments = [];

        foreach ($items as $item) {
            /** @var OrderItem $item */
            $stocks = $placesHolding->get($item->product_id, collect());

            if ($stocks->count() !== 1 || $stocks->first()->quantity < $item->quantity) {
                return false;
            }

            $shipments[] = new OrderShipmentData(
                orderItemId: $item->id,
                placeId: $stocks->first()->place_id,
                quantity: $item->quantity,
            );
        }

        $this->fulfilOrder->handle($order, $shipments);

        return true;
    }
}
