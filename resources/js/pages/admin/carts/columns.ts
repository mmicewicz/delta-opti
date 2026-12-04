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
import { formatMoney, MONEY_LOCALE } from '@/composables/useMoney';
import { cartStatuses, formatDateTime } from '@/lib/orders';
import { sortableHeader } from '@/lib/sorting';
import type { CartListItem } from '@/types';

type ColumnActions = {
    onShow: (cart: CartListItem) => void;
    onDelete: (cart: CartListItem) => void;
};

const quantityFormatter = new Intl.NumberFormat(MONEY_LOCALE);

export function createColumns({
    onShow,
    onDelete,
}: ColumnActions): ColumnDef<CartListItem>[] {
    return [
        {
            accessorKey: 'number',
            header: sortableHeader('Cart'),
            cell: ({ row }) =>
                h(
                    'span',
                    { class: 'font-medium whitespace-nowrap' },
                    row.original.number,
                ),
        },
        {
            id: 'products',
            accessorKey: 'productsCount',
            header: sortableHeader('Products', { alignRight: true }),
            cell: ({ row }) =>
                h(
                    'div',
                    { class: 'text-right tabular-nums' },
                    quantityFormatter.format(row.original.productsCount),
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
            accessorKey: 'status',
            header: 'Status',
            cell: ({ row }) => {
                const { status, paidAt } = row.original;

                return h(
                    Badge,
                    {
                        variant: 'outline',
                        class: cartStatuses[status].classes,
                        title:
                            status === 'paid'
                                ? `Paid ${formatDateTime(paidAt)}`
                                : undefined,
                        'data-test': 'cart-status',
                    },
                    () => cartStatuses[status].label,
                );
            },
        },
        {
            accessorKey: 'updatedAt',
            header: sortableHeader('Last change'),
            cell: ({ row }) =>
                h(
                    'span',
                    { class: 'text-sm whitespace-nowrap' },
                    formatDateTime(row.original.updatedAt),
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
                const cart = row.original;

                return h('div', { class: 'flex justify-end' }, [
                    h(DropdownMenu, {}, () => [
                        h(DropdownMenuTrigger, { asChild: true }, () =>
                            h(
                                Button,
                                {
                                    variant: 'ghost',
                                    size: 'icon',
                                    'data-test': 'cart-row-actions',
                                },
                                () => h(MoreHorizontal, { class: 'h-4 w-4' }),
                            ),
                        ),
                        h(DropdownMenuContent, { align: 'end' }, () => [
                            h(
                                DropdownMenuItem,
                                {
                                    'data-test': 'cart-show-action',
                                    onClick: () => onShow(cart),
                                },
                                () => 'Details',
                            ),
                            h(
                                DropdownMenuItem,
                                {
                                    'data-test': 'cart-delete-action',
                                    variant: 'destructive',
                                    onClick: () => onDelete(cart),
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
