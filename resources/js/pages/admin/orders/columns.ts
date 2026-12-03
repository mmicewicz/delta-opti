import type { ColumnDef } from '@tanstack/vue-table';
import { h } from 'vue';
import { Badge } from '@/components/ui/badge';
import { formatMoney, MONEY_LOCALE } from '@/composables/useMoney';
import type { Order, OrderStatus } from '@/types';

type BadgeVariant = 'default' | 'secondary' | 'destructive' | 'outline';

const statusVariants: Record<OrderStatus, BadgeVariant> = {
    ordered: 'outline',
    paid: 'secondary',
    processing: 'secondary',
    delivered: 'default',
    cancelled: 'destructive',
};

const quantityFormatter = new Intl.NumberFormat(MONEY_LOCALE);

const formatDate = (value: string | null): string =>
    value
        ? new Date(value).toLocaleString(MONEY_LOCALE, {
              dateStyle: 'short',
              timeStyle: 'short',
          })
        : '—';

export function createColumns(): ColumnDef<Order>[] {
    return [
        {
            accessorKey: 'id',
            header: 'Order',
            cell: ({ row }) =>
                h('div', { class: 'space-y-1' }, [
                    h('div', { class: 'font-medium' }, `#${row.original.id}`),
                    h(
                        'div',
                        {
                            class: 'text-xs whitespace-nowrap text-muted-foreground',
                        },
                        formatDate(row.original.createdAt),
                    ),
                ]),
        },
        {
            id: 'customer',
            header: 'Customer',
            cell: ({ row }) =>
                h('div', { class: 'space-y-1' }, [
                    h(
                        'div',
                        { class: 'font-medium' },
                        `${row.original.firstName} ${row.original.lastName}`,
                    ),
                    h(
                        'div',
                        { class: 'text-xs text-muted-foreground' },
                        row.original.email,
                    ),
                    h(
                        'div',
                        { class: 'text-xs text-muted-foreground' },
                        row.original.phone,
                    ),
                ]),
        },
        {
            id: 'items',
            header: 'Items',
            cell: ({ row }) =>
                h(
                    'ul',
                    { class: 'space-y-1 text-sm' },
                    row.original.items.map((item) =>
                        h('li', { class: 'flex gap-2' }, [
                            h(
                                'span',
                                { class: 'tabular-nums text-muted-foreground' },
                                `${quantityFormatter.format(item.quantity)} ×`,
                            ),
                            h('span', item.productName),
                            h(
                                'span',
                                {
                                    class: 'ml-auto pl-2 tabular-nums whitespace-nowrap text-muted-foreground',
                                },
                                formatMoney(item.gross, item.currencyCode),
                            ),
                        ]),
                    ),
                ),
        },
        {
            id: 'delivery',
            header: 'Payment / delivery',
            cell: ({ row }) =>
                h('div', { class: 'space-y-1 text-sm' }, [
                    h('div', row.original.paymentMethodName),
                    h(
                        'div',
                        { class: 'text-muted-foreground' },
                        row.original.carrierName,
                    ),
                ]),
        },
        {
            accessorKey: 'status',
            header: 'Status',
            cell: ({ row }) =>
                h(
                    Badge,
                    {
                        variant: statusVariants[row.original.status],
                        'data-test': 'order-status',
                    },
                    () => row.original.statusLabel,
                ),
        },
        {
            id: 'total',
            header: () => h('div', { class: 'text-right' }, 'Total'),
            cell: ({ row }) => {
                const { currencyCode, totalNet, totalGross } = row.original;

                if (!currencyCode) {
                    return h(
                        'div',
                        { class: 'text-right text-muted-foreground' },
                        '—',
                    );
                }

                return h('div', { class: 'text-right whitespace-nowrap' }, [
                    h(
                        'div',
                        { class: 'font-medium tabular-nums' },
                        formatMoney(totalGross, currencyCode),
                    ),
                    h(
                        'div',
                        { class: 'text-xs tabular-nums text-muted-foreground' },
                        `net ${formatMoney(totalNet, currencyCode)}`,
                    ),
                ]);
            },
        },
    ];
}
