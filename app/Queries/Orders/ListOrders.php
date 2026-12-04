<?php

namespace App\Queries\Orders;

use App\Data\SortData;
use App\Enums\OrderStatus;
use App\Models\Order;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class ListOrders
{
    /**
     * Get a page of orders, optionally filtered by the order number or the
     * buyer's name or email, shaped for the admin listing: only what the
     * table shows. The full order is read by ShowOrder. The total and the
     * units are summed in the database from the copied items; the total is
     * in the minor unit.
     * Orders are sorted by the requested column, or newest first.
     *
     * @return LengthAwarePaginator<int, array{id: int, number: string, status: string, statusLabel: string, firstName: string, lastName: string, email: string, currencyCode: string, unitsCount: int, totalGross: int, awaitsFulfilment: bool, paidAt: string|null, createdAt: string|null}>
     */
    public function handle(?string $search = null, SortData $sort = new SortData, int $perPage = 15): LengthAwarePaginator
    {
        $query = Order::query()
            ->withSum('items as total_gross', DB::raw('gross * quantity'))
            ->withSum('items as units_count', 'quantity')
            ->when($search, fn (Builder $query, string $search) => $query->whereAny(
                ['number', 'first_name', 'last_name', 'email'],
                'like',
                '%'.addcslashes($search, '\\%_').'%',
            ));

        $sortBy = $this->sorts()[$sort->column ?? ''] ?? null;

        if ($sortBy === null) {
            $query->latest()->orderByDesc('id');
        } else {
            $sortBy($query, $sort)->orderBy('id', $sort->direction);
        }

        return $query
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
                'unitsCount' => (int) $order->getAttribute('units_count'),
                'totalGross' => (int) $order->getAttribute('total_gross'),
                'awaitsFulfilment' => $order->awaitsFulfilment(),
                'paidAt' => $order->paid_at?->toIso8601String(),
                'createdAt' => $order->created_at?->toIso8601String(),
            ]);
    }

    /**
     * Get the columns the listing can be sorted by, keyed as the table
     * names them. Statuses sort in the order an order goes through them.
     *
     * @return array<string, Closure(Builder<Order>, SortData): Builder<Order>>
     */
    private function sorts(): array
    {
        $statuses = OrderStatus::cases();
        $statusPositions = implode(' ', array_fill(0, count($statuses), 'when ? then ?'));
        $statusBindings = collect($statuses)
            ->flatMap(fn (OrderStatus $status, int $position): array => [$status->value, $position])
            ->all();

        return [
            'number' => fn (Builder $query, SortData $sort) => $query->orderBy('number', $sort->direction),
            'createdAt' => fn (Builder $query, SortData $sort) => $query->orderBy('created_at', $sort->direction),
            'paidAt' => fn (Builder $query, SortData $sort) => $query->orderBy('paid_at', $sort->direction),
            'units' => fn (Builder $query, SortData $sort) => $query->orderBy('units_count', $sort->direction),
            'customer' => fn (Builder $query, SortData $sort) => $query->orderBy('last_name', $sort->direction)->orderBy('first_name', $sort->direction),
            'status' => fn (Builder $query, SortData $sort) => $query->orderByRaw(
                'case status '.$statusPositions.' end '.($sort->direction === 'desc' ? 'desc' : 'asc'),
                $statusBindings,
            ),
            'total' => fn (Builder $query, SortData $sort) => $query->orderBy('total_gross', $sort->direction),
        ];
    }
}
