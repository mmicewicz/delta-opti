import type { ColumnDef } from '@tanstack/vue-table';
import { MoreHorizontal, PackageCheck } from '@lucide/vue';
import { h } from 'vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { formatMoney, MONEY_LOCALE } from '@/composables/useMoney';
import { formatDateTime, orderStatusClasses } from '@/lib/orders';
import { sortableHeader } from '@/lib/sorting';
import type { OrderListItem } from '@/types';

type ColumnActions = {
    onShow: (order: OrderListItem) => void;
    onFulfil: (order: OrderListItem) => void;
    onDelete: (order: OrderListItem) => void;
};

const quantityFormatter = new Intl.NumberFormat(MONEY_LOCALE);

export function createColumns({
    onShow,
    onFulfil,
    onDelete,
}: ColumnActions): ColumnDef<OrderListItem>[] {
    return [
        {
            accessorKey: 'number',
            header: sortableHeader('Order'),
            cell: ({ row }) =>
                h(
                    'span',
                    { class: 'font-medium whitespace-nowrap' },
                    row.original.number,
                ),
        },
        {
            accessorKey: 'createdAt',
            header: sortableHeader('Date'),
            cell: ({ row }) =>
                h(
                    'span',
                    { class: 'text-sm whitespace-nowrap' },
                    formatDateTime(row.original.createdAt),
                ),
        },
        {
            accessorKey: 'paidAt',
            header: sortableHeader('Paid'),
            cell: ({ row }) =>
                h(
                    'span',
                    {
                        class: [
                            'text-sm whitespace-nowrap',
                            { 'text-muted-foreground': !row.original.paidAt },
                        ],
                    },
                    formatDateTime(row.original.paidAt),
                ),
        },
        {
            id: 'customer',
            accessorFn: (order) => order.lastName,
            header: sortableHeader('Customer'),
            cell: ({ row }) =>
                h('div', [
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
                ]),
        },
        {
            accessorKey: 'status',
            header: sortableHeader('Status'),
            cell: ({ row }) =>
                h(
                    Badge,
                    {
                        variant: 'outline',
                        class: orderStatusClasses[row.original.status],
                        'data-test': 'order-status',
                    },
                    () => row.original.statusLabel,
                ),
        },
        {
            id: 'units',
            accessorKey: 'unitsCount',
            header: sortableHeader('Units', { alignRight: true }),
            cell: ({ row }) =>
                h(
                    'div',
                    { class: 'text-right tabular-nums' },
                    quantityFormatter.format(row.original.unitsCount),
                ),
        },
        {
            id: 'total',
            accessorKey: 'totalGross',
            header: sortableHeader('Total', { alignRight: true }),
            cell: ({ row }) =>
                h(
                    'div',
                    {
                        class: 'text-right font-medium whitespace-nowrap tabular-nums',
                    },
                    formatMoney(
                        row.original.totalGross,
                        row.original.currencyCode,
                    ),
                ),
        },
        {
            id: 'actions',
            header: () => h('div', { class: 'text-right' }, 'Options'),
            cell: ({ row }) => {
                const order = row.original;

                return h(
                    'div',
                    { class: 'flex items-center justify-end gap-2' },
                    [
                        order.awaitsFulfilment
                            ? h(
                                  Button,
                                  {
                                      variant: 'outline',
                                      size: 'sm',
                                      'data-test': 'order-fulfil-action',
                                      onClick: () => onFulfil(order),
                                  },
                                  () => [
                                      h(PackageCheck, { class: 'h-4 w-4' }),
                                      'Fulfil',
                                  ],
                              )
                            : null,
                        h(DropdownMenu, {}, () => [
                            h(DropdownMenuTrigger, { asChild: true }, () =>
                                h(
                                    Button,
                                    {
                                        variant: 'ghost',
                                        size: 'icon',
                                        'data-test': 'order-row-actions',
                                    },
                                    () =>
                                        h(MoreHorizontal, { class: 'h-4 w-4' }),
                                ),
                            ),
                            h(DropdownMenuContent, { align: 'end' }, () => [
                                h(
                                    DropdownMenuItem,
                                    {
                                        'data-test': 'order-show-action',
                                        onClick: () => onShow(order),
                                    },
                                    () => 'Details',
                                ),
                                h(
                                    DropdownMenuItem,
                                    {
                                        'data-test': 'order-delete-action',
                                        variant: 'destructive',
                                        onClick: () => onDelete(order),
                                    },
                                    () => 'Delete',
                                ),
                            ]),
                        ]),
                    ],
                );
            },
        },
    ];
}
