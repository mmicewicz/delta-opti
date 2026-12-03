<?php

namespace App\Queries\Orders;

use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Pagination\LengthAwarePaginator;

class ListOrders
{
    /**
     * Get a page of orders, newest first, optionally filtered by the buyer's
     * name or email, with their items and totals, shaped for the admin
     * listing. Totals are summed from the copied item amounts, so they stay
     * as they were when the order was placed. Amounts are in the minor unit.
     *
     * @return LengthAwarePaginator<int, array{id: int, status: string, statusLabel: string, firstName: string, lastName: string, email: string, phone: string, shippingAddress: string, shippingCity: string, shippingPostalCode: string, shippingCountry: string, billingName: string, billingCompany: string|null, billingTaxNumber: string|null, billingAddress: string, billingCity: string, billingPostalCode: string, billingCountry: string, paymentMethodName: string, carrierName: string, currencyCode: string|null, totalNet: int, totalGross: int, items: list<array{id: int, productId: int|null, productName: string, productSku: string, currencyCode: string, taxRate: int, net: int, gross: int, quantity: int}>, createdAt: string|null}>
     */
    public function handle(?string $search = null, int $perPage = 15): LengthAwarePaginator
    {
        return Order::query()
            ->with('items')
            ->when($search, fn ($query, string $search) => $query->whereAny(
                ['first_name', 'last_name', 'email'],
                'like',
                '%'.addcslashes($search, '\\%_').'%',
            ))
            ->latest()
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString()
            ->through(fn (Order $order): array => [
                'id' => $order->id,
                'status' => $order->status->value,
                'statusLabel' => $order->status->label(),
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
                'currencyCode' => $order->items->first()?->currency_code,
                'totalNet' => (int) $order->items->sum(fn (OrderItem $item): int => $item->net * $item->quantity),
                'totalGross' => (int) $order->items->sum(fn (OrderItem $item): int => $item->gross * $item->quantity),
                'items' => $order->items
                    ->map(fn (OrderItem $item): array => [
                        'id' => $item->id,
                        'productId' => $item->product_id,
                        'productName' => $item->product_name,
                        'productSku' => $item->product_sku,
                        'currencyCode' => $item->currency_code,
                        'taxRate' => $item->tax_rate,
                        'net' => $item->net,
                        'gross' => $item->gross,
                        'quantity' => $item->quantity,
                    ])
                    ->values()
                    ->all(),
                'createdAt' => $order->created_at?->toIso8601String(),
            ]);
    }
}
