import type { ColumnDef } from '@tanstack/vue-table';
import { h } from 'vue';
import { formatMoney, MONEY_LOCALE } from '@/composables/useMoney';
import type { Cart } from '@/types';

const quantityFormatter = new Intl.NumberFormat(MONEY_LOCALE);

const formatDate = (value: string | null): string =>
    value
        ? new Date(value).toLocaleString(MONEY_LOCALE, {
              dateStyle: 'short',
              timeStyle: 'short',
          })
        : '—';

export function createColumns(): ColumnDef<Cart>[] {
    return [
        {
            accessorKey: 'id',
            header: 'Cart',
            cell: ({ row }) =>
                h('div', { class: 'space-y-1' }, [
                    h('div', { class: 'font-medium' }, `#${row.original.id}`),
                    h(
                        'div',
                        {
                            class: 'font-mono text-xs text-muted-foreground',
                            title: row.original.sessionId,
                        },
                        `${row.original.sessionId.slice(0, 12)}…`,
                    ),
                ]),
        },
        {
            id: 'items',
            header: 'Reserved products',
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
                                item.gross !== null
                                    ? formatMoney(
                                          item.gross,
                                          row.original.currencyCode,
                                      )
                                    : '—',
                            ),
                        ]),
                    ),
                ),
        },
        {
            accessorKey: 'updatedAt',
            header: 'Last change',
            cell: ({ row }) =>
                h(
                    'span',
                    { class: 'text-sm whitespace-nowrap' },
                    formatDate(row.original.updatedAt),
                ),
        },
        {
            id: 'total',
            header: () => h('div', { class: 'text-right' }, 'Total'),
            cell: ({ row }) => {
                const { currencyCode, totalNet, totalGross } = row.original;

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
