<?php

namespace App\Helpers;

use App\Models\Cart;
use App\Models\Order;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class OrderNumber
{
    public const string CART_PREFIX = 'CART';

    public const string ORDER_PREFIX = 'ORD';

    /**
     * Get the number for a new cart, such as CART/2026/12/0007.
     */
    public static function forCart(CarbonInterface $date): string
    {
        return self::CART_PREFIX.'/'.self::nextSequence($date);
    }

    /**
     * Get the number for a new order placed without a cart, such as
     * ORD/2026/12/0007.
     */
    public static function forOrder(CarbonInterface $date): string
    {
        return self::ORDER_PREFIX.'/'.self::nextSequence($date);
    }

    /**
     * Get the number of the order placed from the given cart: the cart's
     * number with the order prefix, so CART/2026/12/0007 becomes
     * ORD/2026/12/0007.
     */
    public static function forOrderFromCart(Cart $cart): string
    {
        return self::ORDER_PREFIX.'/'.Str::after($cart->number, self::CART_PREFIX.'/');
    }

    /**
     * Get the next sequence within the month of the given date, such as
     * 2026/12/0007. Carts and orders share it, so an order placed from a
     * cart keeps the cart's sequence and no other cart or order gets it.
     * The last numbers are locked, so a cart or order created within a
     * transaction at the same moment waits; the unique index rejects a
     * duplicate that still gets through.
     */
    private static function nextSequence(CarbonInterface $date): string
    {
        $month = $date->format('Y/m/');

        $last = max(
            self::lastSequence(Cart::query(), self::CART_PREFIX.'/'.$month),
            self::lastSequence(Order::query(), self::ORDER_PREFIX.'/'.$month),
        );

        return $month.str_pad((string) ($last + 1), 4, '0', STR_PAD_LEFT);
    }

    /**
     * Get the last sequence number used with the given prefix, or 0.
     *
     * @param  Builder<covariant Model>  $query
     */
    private static function lastSequence(Builder $query, string $prefix): int
    {
        $lastNumber = $query
            ->where('number', 'like', $prefix.'%')
            ->orderByRaw('length(number) desc')
            ->orderByDesc('number')
            ->lockForUpdate()
            ->value('number');

        return $lastNumber === null ? 0 : (int) substr($lastNumber, strlen($prefix));
    }
}
