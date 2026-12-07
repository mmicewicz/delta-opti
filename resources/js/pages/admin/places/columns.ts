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
import type { Place } from '@/types';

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
    onEdit: (place: Place) => void;
    onDelete: (place: Place) => void;
};

export function createColumns({
    onEdit,
    onDelete,
}: ColumnActions): ColumnDef<Place>[] {
    return [
        {
            accessorKey: 'name',
            header: sortableHeader('Name'),
            cell: ({ row }) =>
                h('div', { class: 'flex items-center gap-2' }, [
                    h('span', { class: 'font-medium' }, row.getValue('name')),
                    row.original.isDefault
                        ? h(Badge, {}, () => 'Default')
                        : null,
                ]),
        },
        {
            accessorKey: 'address',
            header: 'Address',
        },
        {
            accessorKey: 'postalCode',
            header: 'Postal code',
        },
        {
            accessorKey: 'city',
            header: sortableHeader('City'),
        },
        {
            accessorKey: 'country',
            header: sortableHeader('Country'),
        },
        {
            accessorKey: 'phone',
            header: 'Phone',
            cell: ({ row }) => row.original.phone ?? '—',
        },
        {
            accessorKey: 'email',
            header: 'Email',
            cell: ({ row }) => row.original.email ?? '—',
        },
        {
            id: 'actions',
            header: () => h('div', { class: 'text-right' }, 'Options'),
            cell: ({ row }) => {
                const place = row.original;

                return h('div', { class: 'flex justify-end' }, [
                    h(DropdownMenu, {}, () => [
                        h(DropdownMenuTrigger, { asChild: true }, () =>
                            h(
                                Button,
                                {
                                    variant: 'ghost',
                                    size: 'icon',
                                    'data-test': 'place-row-actions',
                                },
                                () => h(MoreHorizontal, { class: 'h-4 w-4' }),
                            ),
                        ),
                        h(DropdownMenuContent, { align: 'end' }, () => [
                            h(
                                DropdownMenuItem,
                                {
                                    'data-test': 'place-edit-action',
                                    onClick: () => onEdit(place),
                                },
                                () => 'Edit',
                            ),
                            h(
                                DropdownMenuItem,
                                {
                                    'data-test': 'place-delete-action',
                                    variant: 'destructive',
                                    onClick: () => onDelete(place),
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
