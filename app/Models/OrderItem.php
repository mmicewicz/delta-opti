<?php

namespace App\Models;

use Database\Factories\OrderItemFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A product as it was ordered. Its name, SKU, VAT rate, amounts and
 * currency code are copied when the order is placed, so later changes to
 * the product or its prices leave the order as it was. The product, price
 * and currency references only trace the origin and become null when
 * those are deleted. Amounts are per unit, in the currency's minor unit.
 *
 * @property int $id
 * @property int $order_id
 * @property int|null $product_id
 * @property int|null $product_price_id
 * @property int|null $currency_id
 * @property string $currency_code
 * @property string $product_name
 * @property string $product_sku
 * @property int $tax_rate
 * @property int $net
 * @property int $gross
 * @property int $quantity
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'order_id',
    'product_id',
    'product_price_id',
    'currency_id',
    'currency_code',
    'product_name',
    'product_sku',
    'tax_rate',
    'net',
    'gross',
    'quantity',
])]
class OrderItem extends Model
{
    /** @use HasFactory<OrderItemFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tax_rate' => 'integer',
            'net' => 'integer',
            'gross' => 'integer',
            'quantity' => 'integer',
        ];
    }

    /**
     * Get the order the item belongs to.
     *
     * @return BelongsTo<Order, $this>
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * Get the ordered product, if it still exists.
     *
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * Get the price the product was ordered at, if it still exists.
     *
     * @return BelongsTo<ProductPrice, $this>
     */
    public function productPrice(): BelongsTo
    {
        return $this->belongsTo(ProductPrice::class);
    }

    /**
     * Get the currency the item was ordered in, if it still exists.
     *
     * @return BelongsTo<Currency, $this>
     */
    public function currency(): BelongsTo
    {
        return $this->belongsTo(Currency::class);
    }
}
