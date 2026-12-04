<?php

namespace App\Queries\Orders;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Place;
use App\Models\ProductStock;
use Illuminate\Support\Collection;

class ShowOrderFulfilment
{
    /**
     * Get what a worker needs to fulfil the order: each ordered product
     * that still exists, with the units ordered and the units every place
     * holds now, so the worker can choose where to send them from. Places
     * are ordered by name; a place without the product holds 0.
     *
     * @return array{id: int, number: string, awaitsFulfilment: bool, items: Collection<int, array{id: int, productName: string, productSku: string, quantity: int, stocks: array<int, array{placeId: int, placeName: string, quantity: int}>}>}
     */
    public function handle(Order $order): array
    {
        $items = $order->items()->whereNotNull('product_id')->orderBy('id')->get();
        $places = Place::query()->orderBy('name')->get(['id', 'name']);
        $stocks = ProductStock::query()
            ->whereIn('product_id', $items->pluck('product_id'))
            ->get(['product_id', 'place_id', 'quantity'])
            ->groupBy('product_id')
            ->map(fn (Collection $stocks): Collection => $stocks->pluck('quantity', 'place_id'));

        return [
            'id' => $order->id,
            'number' => $order->number,
            'awaitsFulfilment' => $order->awaitsFulfilment(),
            'items' => $items->map(fn (OrderItem $item): array => [
                'id' => $item->id,
                'productName' => $item->product_name,
                'productSku' => $item->product_sku,
                'quantity' => $item->quantity,
                'stocks' => $places->map(fn (Place $place): array => [
                    'placeId' => $place->id,
                    'placeName' => $place->name,
                    'quantity' => (int) $stocks->get($item->product_id)?->get($place->id, 0),
                ])->all(),
            ]),
        ];
    }
}
