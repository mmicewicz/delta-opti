<?php

namespace App\Observers;

use App\Models\OrderItemShipment;

class OrderItemShipmentObserver
{
    /**
     * Take the shipped units out of the place's stock as soon as the
     * shipment is recorded. It runs inside the fulfilment's transaction, so
     * a failed decrease leaves no shipment behind.
     */
    public function created(OrderItemShipment $shipment): void
    {
        $product = $shipment->orderItem->product;

        if ($product !== null && $shipment->place_id !== null) {
            $product->takeFromStock($shipment->place_id, $shipment->quantity);
        }
    }
}
