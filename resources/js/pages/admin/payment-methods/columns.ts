import type { ColumnDef } from '@tanstack/vue-table';
import { ArrowUpDown, MoreHorizontal } from '@lucide/vue';
import { h } from 'vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import type { PaymentMethod } from '@/types';

function sortableHeader(label: string) {
    return ({
        column,
    }: {
        column: {
            toggleSorting: (desc?: boolean) => void;
            getIsSorted: () => false | 'asc' | 'desc';
        };
    }) =>
        h(
            Button,
            {
                variant: 'ghost',
                size: 'sm',
                class: '-ml-3',
                onClick: () =>
                    column.toggleSorting(column.getIsSorted() === 'asc'),
            },
            () => [label, h(ArrowUpDown, { class: 'ml-2 h-4 w-4' })],
        );
}

type ColumnActions = {
    onEdit: (paymentMethod: PaymentMethod) => void;
    onDelete: (paymentMethod: PaymentMethod) => void;
};

export function createColumns({
    onEdit,
    onDelete,
}: ColumnActions): ColumnDef<PaymentMethod>[] {
    return [
        {
            accessorKey: 'logoUrl',
            header: 'Logo',
            cell: ({ row }) =>
                h('img', {
                    src: row.original.logoUrl,
                    alt: row.original.name,
                    class: 'h-8 max-w-32 object-contain',
                    loading: 'lazy',
                }),
        },
        {
            accessorKey: 'name',
            header: sortableHeader('Name'),
            cell: ({ row }) =>
                h('span', { class: 'font-medium' }, row.getValue('name')),
        },
        {
            accessorKey: 'isActive',
            header: 'Status',
            cell: ({ row }) =>
                h(
                    Badge,
                    {
                        variant: row.getValue('isActive')
                            ? 'secondary'
                            : 'outline',
                    },
                    () => (row.getValue('isActive') ? 'Active' : 'Inactive'),
                ),
        },
        {
            id: 'actions',
            header: () => h('div', { class: 'text-right' }, 'Options'),
            cell: ({ row }) => {
                const paymentMethod = row.original;

                return h('div', { class: 'flex justify-end' }, [
                    h(DropdownMenu, {}, () => [
                        h(DropdownMenuTrigger, { asChild: true }, () =>
                            h(
                                Button,
                                {
                                    variant: 'ghost',
                                    size: 'icon',
                                    'data-test': 'payment-method-row-actions',
                                },
                                () => h(MoreHorizontal, { class: 'h-4 w-4' }),
                            ),
                        ),
                        h(DropdownMenuContent, { align: 'end' }, () => [
                            h(
                                DropdownMenuItem,
                                {
                                    'data-test': 'payment-method-edit-action',
                                    onClick: () => onEdit(paymentMethod),
                                },
                                () => 'Edit',
                            ),
                            h(
                                DropdownMenuItem,
                                {
                                    'data-test': 'payment-method-delete-action',
                                    variant: 'destructive',
                                    onClick: () => onDelete(paymentMethod),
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
