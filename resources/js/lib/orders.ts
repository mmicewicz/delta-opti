import { MONEY_LOCALE } from '@/composables/useMoney';
import type { OrderStatus } from '@/types';

export type BadgeVariant = 'default' | 'secondary' | 'destructive' | 'outline';

/**
 * The badge look of each order status.
 */
export const orderStatusVariants: Record<OrderStatus, BadgeVariant> = {
    ordered: 'outline',
    paid: 'secondary',
    processing: 'secondary',
    fulfilled: 'default',
    delivered: 'default',
    cancelled: 'destructive',
};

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
