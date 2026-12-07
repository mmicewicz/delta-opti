<?php

namespace App\Actions\Orders;

use App\Data\OrderShipmentData;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Place;
use App\Models\Product;
use App\Models\ProductStock;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class FulfilOrderAutomatically
{
    public function __construct(
        private readonly FulfilOrder $fulfilOrder,
    ) {}

    /**
     * Fulfil the order without a worker, choosing where every product is
     * sent from. The default place sends as many units as it holds; the
     * rest, or everything when there is no default place or it holds none,
     * comes from the place holding the most units of the product, and only
     * when that one runs out from the next biggest. Only when the places
     * together hold too few units is the order left for a worker. The
     * order's products are locked while the places are chosen, so the
     * stock cannot change in between; an order that no longer waits for
     * fulfilment is left as it is.
     *
     * @return bool whether the order was fulfilled.
     */
    public function handle(Order $order): bool
    {
        return DB::transaction(function () use ($order): bool {
            /** @var list<int> $productIds */
            $productIds = OrderItem::query()->where('order_id', $order->id)->whereNotNull('product_id')->pluck('product_id')->all();
            Product::lockForStockChange($productIds);

            $order = Order::query()->lockForUpdate()->findOrFail($order->id);
            $items = $order->items()->whereNotNull('product_id')->orderBy('id')->get();

            if (! $order->awaitsFulfilment() || $items->isEmpty()) {
                return false;
            }

            $defaultPlaceId = Place::query()->where('is_default', true)->value('id');
            $stocksByProduct = ProductStock::query()
                ->whereIn('product_id', $productIds)
                ->where('quantity', '>', 0)
                ->get(['product_id', 'place_id', 'quantity'])
                ->groupBy('product_id')
                ->map(fn (Collection $stocks): Collection => $stocks->pluck('quantity', 'place_id'));

            $shipments = $items->map(fn (OrderItem $item): ?array => $this->shipmentsFor(
                $item,
                $stocksByProduct->get($item->product_id, collect()),
                $defaultPlaceId,
            ));

            if ($shipments->containsStrict(null)) {
                return false;
            }

            /** @var list<OrderShipmentData> $allShipments */
            $allShipments = $shipments->collapse()->all();

            $this->fulfilOrder->handle($order, $allShipments);

            return true;
        }, attempts: 3);
    }

    /**
     * Split the units of an ordered product between the places holding it:
     * the default place first, then the others from the one holding the
     * most (the lower id first when two hold the same). An order holds
     * every product once, so each item has the whole stock to itself.
     * Null when the places hold too few units together.
     *
     * @param  Collection<int, int>  $stocks  the units each place holds, keyed by place id.
     * @return list<OrderShipmentData>|null
     */
    private function shipmentsFor(OrderItem $item, Collection $stocks, ?int $defaultPlaceId): ?array
    {
        $places = $stocks
            ->map(fn (int $inPlace, int $placeId): array => ['placeId' => $placeId, 'quantity' => $inPlace])
            ->sortBy([
                fn (array $a, array $b): int => ($b['placeId'] === $defaultPlaceId) <=> ($a['placeId'] === $defaultPlaceId),
                ['quantity', 'desc'],
                ['placeId', 'asc'],
            ]);

        $shipments = [];
        $remaining = $item->quantity;

        foreach ($places as $place) {
            if ($remaining === 0) {
                break;
            }

            $quantity = min($remaining, $place['quantity']);
            $shipments[] = new OrderShipmentData(orderItemId: $item->id, placeId: $place['placeId'], quantity: $quantity);
            $remaining -= $quantity;
        }

        return $remaining === 0 ? $shipments : null;
    }
}
