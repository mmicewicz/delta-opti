<?php

namespace App\Queries\Orders;

use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Pagination\LengthAwarePaginator;

class ListOrders
{
    /**
     * Get a page of orders, newest first, optionally filtered by the buyer's
     * name or email, shaped for the admin listing: only what the table
     * shows. The full order is read by ShowOrder. The total is summed from
     * the copied item amounts, in the minor unit.
     *
     * @return LengthAwarePaginator<int, array{id: int, status: string, statusLabel: string, firstName: string, lastName: string, email: string, currencyCode: string|null, totalGross: int, createdAt: string|null}>
     */
    public function handle(?string $search = null, int $perPage = 15): LengthAwarePaginator
    {
        return Order::query()
            ->with('items:id,order_id,currency_code,gross,quantity')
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
                'currencyCode' => $order->items->first()?->currency_code,
                'totalGross' => (int) $order->items->sum(fn (OrderItem $item): int => $item->gross * $item->quantity),
                'createdAt' => $order->created_at?->toIso8601String(),
            ]);
    }
}
