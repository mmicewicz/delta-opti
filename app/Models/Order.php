<?php

namespace App\Models;

use App\Enums\OrderStatus;
use App\Helpers\OrderNumber;
use App\Observers\OrderObserver;
use Database\Factories\OrderFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * An order placed from a paid cart. Buyers do not log in, so their contact,
 * shipping and invoice data is stored on the order. The payment method and
 * carrier names are copied, so the order still reads correctly after
 * either is renamed or removed. The order is placed in one currency,
 * whose code is copied for the same reason. Its number, such as
 * ORD/2026/12/0007, repeats the number of the cart it was placed from.
 * A paid order is fulfilled automatically, the places its products are
 * sent from chosen by FulfilOrderAutomatically; only when the places hold
 * too few units does it wait for a worker. Until it is fulfilled the order
 * reserves its products; the stock goes down with the fulfilment. A
 * cancelled order gives its units back (see OrderObserver).
 *
 * @property int $id
 * @property string $number
 * @property OrderStatus $status
 * @property int|null $currency_id
 * @property string $currency_code
 * @property string $first_name
 * @property string $last_name
 * @property string $email
 * @property string $phone
 * @property string $shipping_address
 * @property string $shipping_city
 * @property string $shipping_postal_code
 * @property string $shipping_country
 * @property string $billing_name
 * @property string|null $billing_company
 * @property string|null $billing_tax_number
 * @property string $billing_address
 * @property string $billing_city
 * @property string $billing_postal_code
 * @property string $billing_country
 * @property int|null $payment_method_id
 * @property string $payment_method_name
 * @property int|null $carrier_id
 * @property string $carrier_name
 * @property Carbon|null $paid_at
 * @property Carbon|null $fulfilled_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'status',
    'currency_id',
    'currency_code',
    'first_name',
    'last_name',
    'email',
    'phone',
    'shipping_address',
    'shipping_city',
    'shipping_postal_code',
    'shipping_country',
    'billing_name',
    'billing_company',
    'billing_tax_number',
    'billing_address',
    'billing_city',
    'billing_postal_code',
    'billing_country',
    'payment_method_id',
    'payment_method_name',
    'carrier_id',
    'carrier_name',
    'paid_at',
    'fulfilled_at',
])]
#[ObservedBy(OrderObserver::class)]
class Order extends Model
{
    /** @use HasFactory<OrderFactory> */
    use HasFactory;

    /**
     * The model's default values for attributes.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => OrderStatus::Ordered->value,
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => OrderStatus::class,
            'paid_at' => 'datetime',
            'fulfilled_at' => 'datetime',
        ];
    }

    /**
     * Number an order created without a number of its own; an order placed
     * from a cart is given the cart's number.
     */
    protected static function booted(): void
    {
        static::creating(function (Order $order): void {
            $order->number ??= OrderNumber::forOrder($order->created_at ?? now());
        });
    }

    /**
     * Get the ordered products.
     *
     * @return HasMany<OrderItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /**
     * Determine whether the order waits for a worker to send its products,
     * so it still reserves them.
     */
    public function awaitsFulfilment(): bool
    {
        return $this->fulfilled_at === null && in_array($this->status, OrderStatus::awaitingFulfilment(), true);
    }

    /**
     * Limit the query to the orders that wait for a worker to send their
     * products, so they still reserve them.
     *
     * @param  Builder<Order>  $query
     */
    #[Scope]
    protected function awaitingFulfilment(Builder $query): void
    {
        $query->whereNull('fulfilled_at')->whereIn('status', OrderStatus::awaitingFulfilment());
    }

    /**
     * Get the currency the order was placed in, if it still exists.
     *
     * @return BelongsTo<Currency, $this>
     */
    public function currency(): BelongsTo
    {
        return $this->belongsTo(Currency::class);
    }

    /**
     * Get the payment method chosen for the order.
     *
     * @return BelongsTo<PaymentMethod, $this>
     */
    public function paymentMethod(): BelongsTo
    {
        return $this->belongsTo(PaymentMethod::class);
    }

    /**
     * Get the carrier chosen for the order.
     *
     * @return BelongsTo<Carrier, $this>
     */
    public function carrier(): BelongsTo
    {
        return $this->belongsTo(Carrier::class);
    }
}
