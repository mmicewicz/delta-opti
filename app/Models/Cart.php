<?php

namespace App\Models;

use App\Helpers\OrderNumber;
use Database\Factories\CartFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Products a buyer reserved before placing the order. Buyers do not log
 * in, so the cart belongs to their session. It has no status and no buyer
 * data; both come with the order made from it. Its number, such as
 * CART/2026/12/0007, is given when it is created; the order placed from it
 * keeps it as ORD/2026/12/0007.
 *
 * @property int $id
 * @property string $number
 * @property string $session_id
 * @property int $currency_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['session_id', 'currency_id'])]
class Cart extends Model
{
    /** @use HasFactory<CartFactory> */
    use HasFactory;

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
}
