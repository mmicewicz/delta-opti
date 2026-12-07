<?php

namespace App\Services;

use App\Models\Cart;
use App\Models\CartItem;
use Illuminate\Support\Collection;

/**
 * The price arithmetic shared by the catalog, the cart and the order: net
 * and gross amounts at a VAT rate, the price of a product in a currency
 * and the totals of a cart. Amounts are in the minor unit.
 */
class PricingService
{
    /**
     * Calculate the gross amount from a net amount and a VAT rate.
     */
    public function grossFromNet(int $net, int $taxRate): int
    {
        return (int) round($net * (100 + $taxRate) / 100);
    }

    /**
     * Calculate the net amount from a gross amount and a VAT rate.
     */
    public function netFromGross(int $gross, int $taxRate): int
    {
        return (int) round($gross * 100 / (100 + $taxRate));
    }

    /**
     * Determine whether a net and a gross amount agree at a VAT rate,
     * whichever of them was typed in and the other one calculated.
     */
    public function amountsMatch(int $net, int $gross, int $taxRate): bool
    {
        return $this->grossFromNet($net, $taxRate) === $gross
            || $this->netFromGross($gross, $taxRate) === $net;
    }

    /**
     * Get the price of each product in every active currency it has a price
     * set in, grouped by product id, in the order of the currencies. Prices
     * are never converted: in a currency without a price of its own the
     * product is unavailable.
     *
     * @param  Collection<int, list<array{currencyId: int, taxId: int|null, taxRate: int, net: int, gross: int, createdAt: string|null}>>  $currentPrices
     * @param  Collection<int, array{id: int, code: string, name: string, symbol: string, isDefault: bool}>  $activeCurrencies
     * @return Collection<int, list<array{currencyId: int, taxRate: int, net: int, gross: int}>>
     */
    public function pricesInCurrencies(Collection $currentPrices, Collection $activeCurrencies): Collection
    {
        return $currentPrices->map(fn (array $prices): array => array_values(array_filter(
            $activeCurrencies->map(fn (array $currency): ?array => $this->priceIn($prices, $currency['id']))->all(),
        )));
    }

    /**
     * Get a product's price in a currency, or null when it has none there.
     *
     * @param  list<array{currencyId: int, taxRate: int, net: int, gross: int, ...}>  $prices
     * @return array{currencyId: int, taxRate: int, net: int, gross: int}|null
     */
    public function priceIn(array $prices, int $currencyId): ?array
    {
        $price = collect($prices)->firstWhere('currencyId', $currencyId);

        return $price === null ? null : [
            'currencyId' => $price['currencyId'],
            'taxRate' => $price['taxRate'],
            'net' => $price['net'],
            'gross' => $price['gross'],
        ];
    }

    /**
     * Get the current unit price of a cart item in the cart's currency, or
     * null when the product has no price in that currency.
     *
     * @param  array<int, list<array{currencyId: int, taxRate: int, net: int, gross: int, ...}>>  $pricesByProduct  the prices of each product, keyed by product id.
     * @return array{currencyId: int, taxRate: int, net: int, gross: int}|null
     */
    public function unitPrice(Cart $cart, CartItem $item, array $pricesByProduct): ?array
    {
        return $this->priceIn($pricesByProduct[$item->product_id] ?? [], $cart->currency_id);
    }

    /**
     * Sum the cart at the current prices; items without a price in the
     * cart's currency are left out.
     *
     * @param  array<int, list<array{currencyId: int, taxRate: int, net: int, gross: int, ...}>>  $pricesByProduct  the prices of each product, keyed by product id.
     * @return array{net: int, gross: int}
     */
    public function cartTotals(Cart $cart, array $pricesByProduct): array
    {
        $totals = ['net' => 0, 'gross' => 0];

        foreach ($cart->items as $item) {
            $price = $this->unitPrice($cart, $item, $pricesByProduct);

            if ($price !== null) {
                $totals['net'] += $price['net'] * $item->quantity;
                $totals['gross'] += $price['gross'] * $item->quantity;
            }
        }

        return $totals;
    }
}
