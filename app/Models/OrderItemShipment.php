<?php

namespace App\Models;

use Database\Factories\OrderItemShipmentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Units of an ordered product sent from a place when the order was
 * fulfilled, automatically or by a worker. Recording the shipment is what takes the units out of the
 * place's stock. The place name is copied, so the shipment still reads
 * correctly after the place is renamed or removed.
 *
 * @property int $id
 * @property int $order_item_id
 * @property int|null $place_id
 * @property string $place_name
 * @property int $quantity
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['order_item_id', 'place_id', 'place_name', 'quantity'])]
class OrderItemShipment extends Model
{
    /** @use HasFactory<OrderItemShipmentFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
        ];
    }

    /**
     * Take the shipped units out of the place's stock as soon as the
     * shipment is recorded. It runs inside the fulfilment's transaction, so
     * a failed decrease leaves no shipment behind.
     */
    protected static function booted(): void
    {
        static::created(function (OrderItemShipment $shipment): void {
            $product = $shipment->orderItem->product;

            if ($product !== null && $shipment->place_id !== null) {
                $product->takeFromStock($shipment->place_id, $shipment->quantity);
            }
        });
    }

    /**
     * Get the ordered product the shipment sends.
     *
     * @return BelongsTo<OrderItem, $this>
     */
    public function orderItem(): BelongsTo
    {
        return $this->belongsTo(OrderItem::class);
    }

    /**
     * Get the place the units were sent from, if it still exists.
     *
     * @return BelongsTo<Place, $this>
     */
    public function place(): BelongsTo
    {
        return $this->belongsTo(Place::class);
    }
}
