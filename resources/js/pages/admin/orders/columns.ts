import type { ColumnDef } from '@tanstack/vue-table';
import { MoreHorizontal } from '@lucide/vue';
import { h } from 'vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { formatMoney } from '@/composables/useMoney';
import { formatDateTime, orderStatusVariants } from '@/lib/orders';
import type { OrderListItem } from '@/types';

type ColumnActions = {
    onShow: (order: OrderListItem) => void;
    onDelete: (order: OrderListItem) => void;
};

export function createColumns({
    onShow,
    onDelete,
}: ColumnActions): ColumnDef<OrderListItem>[] {
    return [
        {
            accessorKey: 'id',
            header: 'Order',
            cell: ({ row }) =>
                h('span', { class: 'font-medium' }, `#${row.original.id}`),
        },
        {
            accessorKey: 'createdAt',
            header: 'Date',
            cell: ({ row }) =>
                h(
                    'span',
                    { class: 'text-sm whitespace-nowrap' },
                    formatDateTime(row.original.createdAt),
                ),
        },
        {
            id: 'customer',
            header: 'Customer',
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
            header: 'Status',
            cell: ({ row }) =>
                h(
                    Badge,
                    {
                        variant: orderStatusVariants[row.original.status],
                        'data-test': 'order-status',
                    },
                    () => row.original.statusLabel,
                ),
        },
        {
            id: 'total',
            header: () => h('div', { class: 'text-right' }, 'Total'),
            cell: ({ row }) => {
                const { currencyCode, totalGross } = row.original;

                return h(
                    'div',
                    {
                        class: [
                            'text-right whitespace-nowrap tabular-nums',
                            currencyCode
                                ? 'font-medium'
                                : 'text-muted-foreground',
                        ],
                    },
                    currencyCode ? formatMoney(totalGross, currencyCode) : '—',
                );
            },
        },
        {
            id: 'actions',
            header: () => h('div', { class: 'text-right' }, 'Options'),
            cell: ({ row }) => {
                const order = row.original;

                return h('div', { class: 'flex justify-end' }, [
                    h(DropdownMenu, {}, () => [
                        h(DropdownMenuTrigger, { asChild: true }, () =>
                            h(
                                Button,
                                {
                                    variant: 'ghost',
                                    size: 'icon',
                                    'data-test': 'order-row-actions',
                                },
                                () => h(MoreHorizontal, { class: 'h-4 w-4' }),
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
                ]);
            },
        },
    ];
}
