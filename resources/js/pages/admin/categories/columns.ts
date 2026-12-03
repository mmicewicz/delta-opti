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
import type { Category } from '@/types';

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
    onEdit: (category: Category) => void;
    onDelete: (category: Category) => void;
};

export function createColumns({
    onEdit,
    onDelete,
}: ColumnActions): ColumnDef<Category>[] {
    return [
        {
            accessorKey: 'name',
            header: sortableHeader('Name'),
            cell: ({ row }) =>
                h('span', { class: 'font-medium' }, row.getValue('name')),
        },
        {
            accessorKey: 'slug',
            header: 'URL',
            cell: ({ row }) =>
                h(
                    'span',
                    { class: 'font-mono text-sm text-muted-foreground' },
                    row.getValue('slug'),
                ),
        },
        {
            accessorKey: 'productsCount',
            header: () => h('div', { class: 'text-right' }, 'Products'),
            cell: ({ row }) =>
                h(
                    'div',
                    { class: 'text-right tabular-nums' },
                    row.getValue('productsCount'),
                ),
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
                const category = row.original;

                return h('div', { class: 'flex justify-end' }, [
                    h(DropdownMenu, {}, () => [
                        h(DropdownMenuTrigger, { asChild: true }, () =>
                            h(
                                Button,
                                {
                                    variant: 'ghost',
                                    size: 'icon',
                                    'data-test': 'category-row-actions',
                                },
                                () => h(MoreHorizontal, { class: 'h-4 w-4' }),
                            ),
                        ),
                        h(DropdownMenuContent, { align: 'end' }, () => [
                            h(
                                DropdownMenuItem,
                                {
                                    'data-test': 'category-edit-action',
                                    onClick: () => onEdit(category),
                                },
                                () => 'Edit',
                            ),
                            h(
                                DropdownMenuItem,
                                {
                                    'data-test': 'category-delete-action',
                                    variant: 'destructive',
                                    onClick: () => onDelete(category),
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
