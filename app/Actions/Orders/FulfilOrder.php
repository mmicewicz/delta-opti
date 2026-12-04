<?php

namespace App\Actions\Orders;

use App\Data\OrderShipmentData;
use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Place;
use App\Models\Product;
use App\Models\ProductStock;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class FulfilOrder
{
    /**
     * Fulfil an order: record, for each ordered product, how many units are
     * sent from which place. Recording a shipment takes its units out of
     * the place's stock (see OrderItemShipment), and the order becomes
     * fulfilled, so it no longer reserves its products. The products are
     * locked and every place is checked to still hold the units before
     * anything is written; all of it is one transaction.
     *
     * @param  list<OrderShipmentData>  $shipments
     *
     * @throws ValidationException when the order is not waiting for fulfilment, or a place holds too few units.
     */
    public function handle(Order $order, array $shipments): Order
    {
        return DB::transaction(function () use ($order, $shipments): Order {
            /** @var list<int> $productIds */
            $productIds = OrderItem::query()->where('order_id', $order->id)->whereNotNull('product_id')->lockForUpdate()->pluck('product_id')->all();
            Product::lockForStockChange($productIds);

            $order = Order::query()->with('items')->lockForUpdate()->findOrFail($order->id);

            if (! $order->awaitsFulfilment()) {
                throw ValidationException::withMessages(['shipments' => __('This order is not waiting for fulfilment.')]);
            }

            $places = Place::query()->pluck('name', 'id');

            foreach ($shipments as $shipment) {
                $item = $order->items->firstOrFail('id', $shipment->orderItemId);
                $inPlace = (int) ProductStock::query()
                    ->where('product_id', $item->product_id)
                    ->where('place_id', $shipment->placeId)
                    ->value('quantity');

                if ($shipment->quantity > $inPlace) {
                    throw ValidationException::withMessages(['shipments' => __(':place holds only :count units of :name.', [
                        'place' => $places->get($shipment->placeId),
                        'count' => $inPlace,
                        'name' => $item->product_name,
                    ])]);
                }

                $item->shipments()->create([
                    'place_id' => $shipment->placeId,
                    'place_name' => $places->get($shipment->placeId),
                    'quantity' => $shipment->quantity,
                ]);
            }

            $order->update(['status' => OrderStatus::Fulfilled, 'fulfilled_at' => now()]);

            return $order;
        }, attempts: 3);
    }
}
