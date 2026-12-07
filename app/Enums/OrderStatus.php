<?php

namespace App\Enums;

enum OrderStatus: string
{
    case Ordered = 'ordered';
    case Paid = 'paid';
    case Processing = 'processing';
    case Fulfilled = 'fulfilled';
    case Delivered = 'delivered';
    case Cancelled = 'cancelled';

    /**
     * Get the display label for the status.
     */
    public function label(): string
    {
        return match ($this) {
            self::Ordered => 'Ordered',
            self::Paid => 'Paid',
            self::Processing => 'Processing',
            self::Fulfilled => 'Fulfilled',
            self::Delivered => 'Delivered',
            self::Cancelled => 'Cancelled',
        };
    }

    /**
     * Get the statuses of an order that still waits for a worker to send
     * its products. Such an order reserves them.
     *
     * @return list<self>
     */
    public static function awaitingFulfilment(): array
    {
        return [self::Ordered, self::Paid, self::Processing];
    }

    /**
     * Get the statuses a worker may set by hand. Before the fulfilment the
     * order can only move between the waiting statuses or be cancelled;
     * after it, only be delivered or cancelled. The fulfilment itself sets
     * Fulfilled, so a status change never skips the stock decrease. A
     * cancelled order stays cancelled, as cancelling gives its units back
     * to stock and must not happen twice.
     *
     * @return list<self>
     */
    public static function settableByHand(self $current, bool $isFulfilled): array
    {
        if ($current === self::Cancelled) {
            return [self::Cancelled];
        }

        return $isFulfilled
            ? [self::Fulfilled, self::Delivered, self::Cancelled]
            : [...self::awaitingFulfilment(), self::Cancelled];
    }

    /**
     * Get every status with its label, for a select.
     *
     * @return list<array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(
            fn (self $status): array => ['value' => $status->value, 'label' => $status->label()],
            self::cases(),
        );
    }
}
