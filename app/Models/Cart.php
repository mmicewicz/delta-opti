<?php

namespace App\Models;

use App\Helpers\OrderNumber;
use Carbon\CarbonInterface;
use Database\Factories\CartFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Products a buyer reserved before placing the order. Buyers do not log
 * in, so the cart belongs to their session. It has no buyer data; that
 * comes with the order made from it, and the order is made only once the
 * cart is paid. Until then the cart reserves its products for as long as
 * it is fresh: for the configured minutes after its last change. Its
 * number, such as CART/2026/12/0007, is given when it is created; the
 * order placed from it keeps it as ORD/2026/12/0007.
 *
 * @property int $id
 * @property string $number
 * @property string $session_id
 * @property int $currency_id
 * @property Carbon|null $paid_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['session_id', 'currency_id', 'paid_at'])]
class Cart extends Model
{
    /** @use HasFactory<CartFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'paid_at' => 'datetime',
        ];
    }

    /**
     * Number every cart when it is created.
     */
    protected static function booted(): void
    {
        static::creating(function (Cart $cart): void {
            $cart->number ??= OrderNumber::forCart($cart->created_at ?? now());
        });
    }

    /**
     * Get the currency the cart is priced in.
     *
     * @return BelongsTo<Currency, $this>
     */
    public function currency(): BelongsTo
    {
        return $this->belongsTo(Currency::class);
    }

    /**
     * Get the products reserved in the cart.
     *
     * @return HasMany<CartItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(CartItem::class);
    }

    /**
     * Determine whether the cart was paid, so an order was made from it.
     */
    public function isPaid(): bool
    {
        return $this->paid_at !== null;
    }

    /**
     * Determine whether the cart still reserves its products: it is not
     * paid and was created within the reservation time. Changing the cart
     * does not renew the reservation, so a cart cannot hold stock forever.
     */
    public function isReserving(): bool
    {
        return ! $this->isPaid() && $this->created_at?->gte(self::reservedSince()) === true;
    }

    /**
     * Get the moment a cart must have been created after to still reserve
     * its products.
     */
    public static function reservedSince(): CarbonInterface
    {
        return now()->subMinutes(config()->integer('shop.cart_reservation_minutes'));
    }

    /**
     * Limit the query to the carts that still reserve their products.
     *
     * @param  Builder<Cart>  $query
     */
    #[Scope]
    protected function reserving(Builder $query): void
    {
        $query->whereNull('paid_at')->where('created_at', '>=', self::reservedSince());
    }
}
