<?php

namespace App\Actions\Orders;

use App\Data\OrderBuyerData;
use App\Enums\OrderStatus;
use App\Helpers\OrderNumber;
use App\Models\Carrier;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Order;
use App\Models\PaymentMethod;
use App\Models\ProductPrice;
use App\Queries\ProductPrices\ListShopProductPrices;
use App\Services\PricingService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use LogicException;

class CreateOrderFromCart
{
    public function __construct(
        private readonly ListShopProductPrices $listShopProductPrices,
        private readonly PricingService $pricingService,
    ) {}

    /**
     * Make the order from a paid cart: the buyer's data, the carrier and
     * payment method names, and every product at the price the buyer saw
     * in the cart's currency, copied so later changes leave the order as
     * it was. The order keeps the cart's number and starts as paid, so once
     * the transaction commits it is fulfilled automatically (see
     * OrderObserver and FulfilPaidOrder), which is when the stock goes down.
     *
     * @throws LogicException when the cart is not paid.
     * @throws ValidationException when a product has no price in the cart's currency.
     */
    public function handle(Cart $cart, OrderBuyerData $buyer): Order
    {
        if (! $cart->isPaid()) {
            throw new LogicException("Cart {$cart->number} is not paid, so no order can be made from it.");
        }

        return DB::transaction(function () use ($cart, $buyer): Order {
            $cart->loadMissing(['currency', 'items.product']);

            /** @var list<int> $productIds */
            $productIds = $cart->items->pluck('product_id')->all();
            $shopPrices = $this->listShopProductPrices->handle($productIds);
            $priceIds = $this->currentPriceIds($productIds, $cart->currency_id);
            $carrier = Carrier::query()->findOrFail($buyer->carrierId);
            $paymentMethod = PaymentMethod::query()->findOrFail($buyer->paymentMethodId);

            $order = new Order([
                'status' => OrderStatus::Paid,
                'paid_at' => $cart->paid_at,
                'currency_id' => $cart->currency_id,
                'currency_code' => $cart->currency->code,
                'first_name' => $buyer->firstName,
                'last_name' => $buyer->lastName,
                'email' => $buyer->email,
                'phone' => $buyer->phone,
                'shipping_address' => $buyer->shippingAddress,
                'shipping_city' => $buyer->shippingCity,
                'shipping_postal_code' => $buyer->shippingPostalCode,
                'shipping_country' => $buyer->shippingCountry,
                'billing_name' => $buyer->billingName,
                'billing_company' => $buyer->billingCompany,
                'billing_tax_number' => $buyer->billingTaxNumber,
                'billing_address' => $buyer->billingAddress,
                'billing_city' => $buyer->billingCity,
                'billing_postal_code' => $buyer->billingPostalCode,
                'billing_country' => $buyer->billingCountry,
                'payment_method_id' => $paymentMethod->id,
                'payment_method_name' => $paymentMethod->name,
                'carrier_id' => $carrier->id,
                'carrier_name' => $carrier->name,
            ]);
            $order->number = OrderNumber::forOrderFromCart($cart);
            $order->save();

            $order->items()->createMany($cart->items->map(function (CartItem $item) use ($cart, $shopPrices, $priceIds): array {
                $price = $this->pricingService->unitPrice($cart, $item, $shopPrices->all());

                if ($price === null) {
                    throw ValidationException::withMessages(['cart' => __(':name cannot be bought in this currency any more.', ['name' => $item->product->name])]);
                }

                return [
                    'product_id' => $item->product_id,
                    'product_price_id' => $priceIds->get($item->product_id),
                    'product_name' => $item->product->name,
                    'product_sku' => $item->product->sku,
                    'tax_rate' => $price['taxRate'],
                    'net' => $price['net'],
                    'gross' => $price['gross'],
                    'quantity' => $item->quantity,
                ];
            })->all());

            return $order;
        });
    }

    /**
     * Get the id of the current price of each product in the currency,
     * keyed by product id, to trace where an ordered price came from.
     *
     * @param  list<int>  $productIds
     * @return Collection<int, int>
     */
    private function currentPriceIds(array $productIds, int $currencyId): Collection
    {
        return ProductPrice::query()
            ->whereIn('product_id', $productIds)
            ->where('currency_id', $currencyId)
            ->groupBy('product_id')
            ->selectRaw('product_id, max(id) as id')
            ->pluck('id', 'product_id');
    }
}
