<?php

namespace App\Queries\Orders;

use App\Models\Order;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class ListOrders
{
    /**
     * Get a page of orders, newest first, optionally filtered by the order
     * number or the buyer's name or email, shaped for the admin listing: only what the table
     * shows. The full order is read by ShowOrder. The total is summed in the
     * database from the copied item amounts, in the minor unit.
     *
     * @return LengthAwarePaginator<int, array{id: int, number: string, status: string, statusLabel: string, firstName: string, lastName: string, email: string, currencyCode: string, totalGross: int, createdAt: string|null}>
     */
    public function handle(?string $search = null, int $perPage = 15): LengthAwarePaginator
    {
        return Order::query()
            ->withSum('items as total_gross', DB::raw('gross * quantity'))
            ->when($search, fn ($query, string $search) => $query->whereAny(
                ['number', 'first_name', 'last_name', 'email'],
                'like',
                '%'.addcslashes($search, '\\%_').'%',
            ))
            ->latest()
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString()
            ->through(fn (Order $order): array => [
                'id' => $order->id,
                'number' => $order->number,
                'status' => $order->status->value,
                'statusLabel' => $order->status->label(),
                'firstName' => $order->first_name,
                'lastName' => $order->last_name,
                'email' => $order->email,
                'currencyCode' => $order->currency_code,
                'totalGross' => (int) $order->total_gross,
                'createdAt' => $order->created_at?->toIso8601String(),
            ]);
    }
}
