<?php

namespace App\Actions\Orders;

use App\Data\OrderShipmentData;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Place;
use App\Models\ProductStock;
use Illuminate\Support\Collection;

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
     * together hold too few units is the order left for a worker. Call it
     * within the transaction that locked the order's products.
     *
     * @return bool whether the order was fulfilled.
     */
    public function handle(Order $order): bool
    {
        $items = $order->items()->whereNotNull('product_id')->orderBy('id')->get();

        if ($items->isEmpty()) {
            return false;
        }

        $defaultPlaceId = Place::query()->where('is_default', true)->value('id');
        $stocksByProduct = ProductStock::query()
            ->whereIn('product_id', $items->pluck('product_id'))
            ->where('quantity', '>', 0)
            ->get(['product_id', 'place_id', 'quantity'])
            ->groupBy('product_id')
            ->map(fn (Collection $stocks): Collection => $stocks->pluck('quantity', 'place_id'));

        $shipments = [];

        foreach ($items as $item) {
            /** @var OrderItem $item */
            /** @var Collection<int, int> $stocks */
            $stocks = $stocksByProduct->get($item->product_id, collect());
            $plan = $this->plan($item->quantity, $stocks, $defaultPlaceId);

            if ($plan === null) {
                return false;
            }

            foreach ($plan as $placeId => $quantity) {
                $shipments[] = new OrderShipmentData(orderItemId: $item->id, placeId: $placeId, quantity: $quantity);
                $stocks->put($placeId, $stocks->get($placeId) - $quantity);
            }
        }

        $this->fulfilOrder->handle($order, $shipments);

        return true;
    }

    /**
     * Split the units ordered between the places holding the product: the
     * default place first, then the others from the one holding the most
     * (the lower id first when two hold the same). Null when they hold too
     * few units together.
     *
     * @param  Collection<int, int>  $stocks  the units each place holds, keyed by place id.
     * @return array<int, int>|null the units to send, keyed by place id.
     */
    private function plan(int $quantity, Collection $stocks, ?int $defaultPlaceId): ?array
    {
        $places = $stocks
            ->filter(fn (int $inPlace): bool => $inPlace > 0)
            ->map(fn (int $inPlace, int $placeId): array => ['placeId' => $placeId, 'quantity' => $inPlace])
            ->sort(fn (array $a, array $b): int => [$b['placeId'] === $defaultPlaceId, $b['quantity'], $a['placeId']]
                <=> [$a['placeId'] === $defaultPlaceId, $a['quantity'], $b['placeId']]);

        $plan = [];
        $remaining = $quantity;

        foreach ($places as $place) {
            if ($remaining === 0) {
                break;
            }

            $take = min($remaining, $place['quantity']);
            $plan[$place['placeId']] = $take;
            $remaining -= $take;
        }

        return $remaining === 0 ? $plan : null;
    }
}
