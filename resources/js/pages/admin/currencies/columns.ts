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
import type { Currency } from '@/types';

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
    onEdit: (currency: Currency) => void;
    onDelete: (currency: Currency) => void;
};

export function createColumns({
    onEdit,
    onDelete,
}: ColumnActions): ColumnDef<Currency>[] {
    return [
        {
            accessorKey: 'code',
            header: sortableHeader('Code'),
            cell: ({ row }) =>
                h('span', { class: 'font-mono' }, row.getValue('code')),
        },
        {
            accessorKey: 'name',
            header: sortableHeader('Name'),
            cell: ({ row }) =>
                h('span', { class: 'font-medium' }, row.getValue('name')),
        },
        {
            accessorKey: 'symbol',
            header: 'Symbol',
        },
        {
            accessorKey: 'isActive',
            header: 'Status',
            cell: ({ row }) =>
                h('div', { class: 'flex gap-1' }, [
                    h(
                        Badge,
                        {
                            variant: row.original.isActive
                                ? 'secondary'
                                : 'outline',
                        },
                        () => (row.original.isActive ? 'Active' : 'Inactive'),
                    ),
                    row.original.isDefault
                        ? h(Badge, {}, () => 'Default')
                        : null,
                ]),
        },
        {
            id: 'actions',
            header: () => h('div', { class: 'text-right' }, 'Options'),
            cell: ({ row }) => {
                const currency = row.original;

                return h('div', { class: 'flex justify-end' }, [
                    h(DropdownMenu, {}, () => [
                        h(DropdownMenuTrigger, { asChild: true }, () =>
                            h(
                                Button,
                                {
                                    variant: 'ghost',
                                    size: 'icon',
                                    'data-test': 'currency-row-actions',
                                },
                                () => h(MoreHorizontal, { class: 'h-4 w-4' }),
                            ),
                        ),
                        h(DropdownMenuContent, { align: 'end' }, () => [
                            h(
                                DropdownMenuItem,
                                {
                                    'data-test': 'currency-edit-action',
                                    onClick: () => onEdit(currency),
                                },
                                () => 'Edit',
                            ),
                            h(
                                DropdownMenuItem,
                                {
                                    'data-test': 'currency-delete-action',
                                    variant: 'destructive',
                                    onClick: () => onDelete(currency),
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
