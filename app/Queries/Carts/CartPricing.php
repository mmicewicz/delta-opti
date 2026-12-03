<?php

namespace App\Queries\Carts;

use App\Models\Cart;
use App\Models\CartItem;
use Illuminate\Support\Collection;

class CartPricing
{
    /**
     * Get the current unit price of a cart item in the cart's currency, or
     * null when the product has no price in that currency.
     *
     * @param  Collection<int, list<array{currencyId: int, taxId: int|null, taxRate: int, net: int, gross: int, createdAt: string|null}>>  $currentPrices
     * @return array{taxRate: int, net: int, gross: int}|null
     */
    public static function unitPrice(Cart $cart, CartItem $item, Collection $currentPrices): ?array
    {
        $price = collect($currentPrices->get($item->product_id, []))
            ->firstWhere('currencyId', $cart->currency_id);

        return $price === null ? null : [
            'taxRate' => $price['taxRate'],
            'net' => $price['net'],
            'gross' => $price['gross'],
        ];
    }

    /**
     * Sum the cart at the current prices; items without a price in the
     * cart's currency are left out.
     *
     * @param  Collection<int, list<array{currencyId: int, taxId: int|null, taxRate: int, net: int, gross: int, createdAt: string|null}>>  $currentPrices
     * @return array{net: int, gross: int}
     */
    public static function totals(Cart $cart, Collection $currentPrices): array
    {
        $net = 0;
        $gross = 0;

        foreach ($cart->items as $item) {
            $price = self::unitPrice($cart, $item, $currentPrices);

            if ($price !== null) {
                $net += $price['net'] * $item->quantity;
                $gross += $price['gross'] * $item->quantity;
            }
        }

        return ['net' => $net, 'gross' => $gross];
    }
}
