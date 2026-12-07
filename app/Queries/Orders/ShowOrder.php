<?php

namespace App\Queries\Orders;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderItemShipment;
use Illuminate\Support\Collection;

class ShowOrder
{
    /**
     * Get the full order with its items and totals, shaped for the order
     * details in the admin panel. Totals are summed from the copied item
     * amounts, so they stay as they were when the order was placed.
     * Amounts are in the minor unit. Each item lists the places it was sent
     * from once the order is fulfilled, and the order lists the statuses a
     * worker may set by hand now.
     *
     * @return array{id: int, number: string, status: string, statusLabel: string, settableStatuses: list<string>, awaitsFulfilment: bool, paidAt: string|null, fulfilledAt: string|null, firstName: string, lastName: string, email: string, phone: string, shippingAddress: string, shippingCity: string, shippingPostalCode: string, shippingCountry: string, billingName: string, billingCompany: string|null, billingTaxNumber: string|null, billingAddress: string, billingCity: string, billingPostalCode: string, billingCountry: string, paymentMethodName: string, carrierName: string, currencyCode: string, totalNet: int, totalGross: int, items: Collection<int, array{id: int, productId: int|null, productName: string, productSku: string, taxRate: int, net: int, gross: int, quantity: int, shipments: array<int, array{placeName: string, quantity: int}>}>, createdAt: string|null}
     */
    public function handle(Order $order): array
    {
        $order->loadMissing('items.shipments');

        return [
            'id' => $order->id,
            'number' => $order->number,
            'status' => $order->status->value,
            'statusLabel' => $order->status->label(),
            'settableStatuses' => array_map(
                fn (OrderStatus $status): string => $status->value,
                OrderStatus::settableByHand($order->status, $order->fulfilled_at !== null),
            ),
            'awaitsFulfilment' => $order->awaitsFulfilment(),
            'paidAt' => $order->paid_at?->toIso8601String(),
            'fulfilledAt' => $order->fulfilled_at?->toIso8601String(),
            'firstName' => $order->first_name,
            'lastName' => $order->last_name,
            'email' => $order->email,
            'phone' => $order->phone,
            'shippingAddress' => $order->shipping_address,
            'shippingCity' => $order->shipping_city,
            'shippingPostalCode' => $order->shipping_postal_code,
            'shippingCountry' => $order->shipping_country,
            'billingName' => $order->billing_name,
            'billingCompany' => $order->billing_company,
            'billingTaxNumber' => $order->billing_tax_number,
            'billingAddress' => $order->billing_address,
            'billingCity' => $order->billing_city,
            'billingPostalCode' => $order->billing_postal_code,
            'billingCountry' => $order->billing_country,
            'paymentMethodName' => $order->payment_method_name,
            'carrierName' => $order->carrier_name,
            'currencyCode' => $order->currency_code,
            'totalNet' => (int) $order->items->sum(fn (OrderItem $item): int => $item->net * $item->quantity),
            'totalGross' => (int) $order->items->sum(fn (OrderItem $item): int => $item->gross * $item->quantity),
            'items' => $order->items
                ->map(fn (OrderItem $item): array => [
                    'id' => $item->id,
                    'productId' => $item->product_id,
                    'productName' => $item->product_name,
                    'productSku' => $item->product_sku,
                    'taxRate' => $item->tax_rate,
                    'net' => $item->net,
                    'gross' => $item->gross,
                    'quantity' => $item->quantity,
                    'shipments' => $item->shipments
                        ->map(fn (OrderItemShipment $shipment): array => [
                            'placeName' => $shipment->place_name,
                            'quantity' => $shipment->quantity,
                        ])
                        ->values()
                        ->all(),
                ]),
            'createdAt' => $order->created_at?->toIso8601String(),
        ];
    }
}
