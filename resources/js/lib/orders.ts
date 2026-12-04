import { MONEY_LOCALE } from '@/composables/useMoney';
import type { CartStatus, OrderStatus } from '@/types';

/**
 * Soft colour tones for status badges, each with a light background, a
 * darker text and a matching border, readable in light and dark mode.
 */
const tones = {
    slate: 'border-slate-200 bg-slate-50 text-slate-600 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300',
    sky: 'border-sky-200 bg-sky-50 text-sky-700 dark:border-sky-900 dark:bg-sky-950/60 dark:text-sky-300',
    amber: 'border-amber-200 bg-amber-50 text-amber-700 dark:border-amber-900 dark:bg-amber-950/60 dark:text-amber-300',
    teal: 'border-teal-200 bg-teal-50 text-teal-700 dark:border-teal-900 dark:bg-teal-950/60 dark:text-teal-300',
    emerald:
        'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-900 dark:bg-emerald-950/60 dark:text-emerald-300',
    rose: 'border-rose-200 bg-rose-50 text-rose-700 dark:border-rose-900 dark:bg-rose-950/60 dark:text-rose-300',
} as const;

/**
 * The badge colours of each order status, from waiting (cool) through
 * work in progress (warm) to done (green); cancelled is red.
 */
export const orderStatusClasses: Record<OrderStatus, string> = {
    ordered: tones.slate,
    paid: tones.sky,
    processing: tones.amber,
    fulfilled: tones.teal,
    delivered: tones.emerald,
    cancelled: tones.rose,
};

/**
 * The badge colours and labels of each cart status.
 */
export const cartStatuses: Record<
    CartStatus,
    { label: string; classes: string }
> = {
    paid: { label: 'Paid', classes: tones.emerald },
    reserving: { label: 'Reserving', classes: tones.amber },
    expired: { label: 'Expired', classes: tones.slate },
};

/**
 * The badge colours of the units reserved in carts and in orders.
 */
export const reservationClasses = {
    inCarts: tones.amber,
    inOrders: tones.sky,
} as const;

/**
 * Format an ISO date and time in the shop's locale: "03.12.2026, 22:39".
 */
export function formatDateTime(value: string | null): string {
    return value
        ? new Date(value).toLocaleString(MONEY_LOCALE, {
              dateStyle: 'short',
              timeStyle: 'short',
          })
        : '—';
}
