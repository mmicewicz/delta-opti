import type { ColumnDef } from '@tanstack/vue-table';
import { ImageOff, MoreHorizontal } from '@lucide/vue';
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
import { reservationClasses } from '@/lib/orders';
import { sortableHeader } from '@/lib/sorting';
import type { Category, DefaultCurrency, Place, Product } from '@/types';

/**
 * Which amount of the current price the list shows.
 */
export type PriceType = 'net' | 'gross';

type ColumnActions = {
    places: Place[];
    categories: Category[];
    defaultCurrency: DefaultCurrency | null;
    priceType: PriceType;
    onEdit: (product: Product) => void;
    onDelete: (product: Product) => void;
};

const quantityFormatter = new Intl.NumberFormat(MONEY_LOCALE);

export function createColumns({
    places,
    categories,
    defaultCurrency,
    priceType,
    onEdit,
    onDelete,
}: ColumnActions): ColumnDef<Product>[] {
    const placeNames = new Map(places.map((place) => [place.id, place.name]));
    const categoryNames = new Map(
        categories.map((category) => [category.id, category.name]),
    );

    return [
        {
            id: 'image',
            header: '',
            cell: ({ row }) => {
                const image = row.original.images[0];

                return h(
                    'div',
                    {
                        class: 'flex size-10 items-center justify-center overflow-hidden rounded-md border bg-muted',
                    },
                    image
                        ? h('img', {
                              src: image.url,
                              alt: '',
                              class: 'size-full object-cover',
                          })
                        : h(ImageOff, {
                              class: 'size-4 text-muted-foreground',
                          }),
                );
            },
        },
        {
            accessorKey: 'name',
            header: sortableHeader('Name'),
            cell: ({ row }) =>
                h('div', { class: 'space-y-1' }, [
                    h('div', { class: 'font-medium' }, row.original.name),
                    h('div', { class: 'flex gap-1' }, [
                        row.original.isPromotion
                            ? h(
                                  Badge,
                                  { variant: 'destructive' },
                                  () => 'Promotion',
                              )
                            : null,
                        row.original.isFeatured
                            ? h(
                                  Badge,
                                  { variant: 'secondary' },
                                  () => 'Home page',
                              )
                            : null,
                        row.original.isInSlider
                            ? h(Badge, { variant: 'outline' }, () => 'Slider')
                            : null,
                    ]),
                ]),
        },
        {
            accessorKey: 'sku',
            header: sortableHeader('SKU'),
            cell: ({ row }) =>
                h('span', { class: 'font-mono text-sm' }, row.original.sku),
        },
        {
            id: 'defaultCategory',
            accessorKey: 'defaultCategoryId',
            header: sortableHeader('Category'),
            cell: ({ row }) => {
                const categoryId = row.original.defaultCategoryId;
                const name =
                    categoryId !== null ? categoryNames.get(categoryId) : null;

                return h(
                    'span',
                    { class: name ? 'text-sm' : 'text-muted-foreground' },
                    name ?? '—',
                );
            },
        },
        {
            id: priceType === 'gross' ? 'grossPrice' : 'netPrice',
            accessorFn: (product) =>
                product.currentPrices.find(
                    (currentPrice) =>
                        currentPrice.currencyId === defaultCurrency?.id,
                )?.[priceType],
            header: sortableHeader(
                `${priceType === 'gross' ? 'Gross price' : 'Net price'}${defaultCurrency ? ` (${defaultCurrency.code})` : ''}`,
                { alignRight: true },
            ),
            cell: ({ row }) => {
                const price = row.original.currentPrices.find(
                    (currentPrice) =>
                        currentPrice.currencyId === defaultCurrency?.id,
                );

                if (!defaultCurrency || !price) {
                    return h(
                        'div',
                        { class: 'text-right text-muted-foreground' },
                        '—',
                    );
                }

                return h(
                    'div',
                    {
                        class: 'text-right tabular-nums whitespace-nowrap',
                        'data-test': 'product-price',
                    },
                    formatMoney(
                        priceType === 'gross' ? price.gross : price.net,
                        defaultCurrency.code,
                    ),
                );
            },
        },
        {
            id: 'stock',
            accessorFn: (product) =>
                product.stocks.reduce((sum, stock) => sum + stock.quantity, 0),
            header: sortableHeader('Stock', { alignRight: true }),
            cell: ({ row }) => {
                const { stocks, reserved } = row.original;
                const total = stocks.reduce(
                    (sum, stock) => sum + stock.quantity,
                    0,
                );
                const free = Math.max(
                    0,
                    total - reserved.inCarts - reserved.inOrders,
                );
                const reservationBadge = (
                    quantity: number,
                    classes: string,
                    title: string,
                ) =>
                    quantity > 0
                        ? h(
                              Badge,
                              {
                                  variant: 'outline',
                                  class: [
                                      'h-5 min-w-5 px-1.5 text-[11px] tabular-nums',
                                      classes,
                                  ],
                                  title,
                              },
                              () => quantityFormatter.format(quantity),
                          )
                        : null;

                return h(
                    'div',
                    { class: 'flex items-center justify-end gap-1.5' },
                    [
                        reservationBadge(
                            reserved.inCarts,
                            reservationClasses.inCarts,
                            `${quantityFormatter.format(reserved.inCarts)} reserved in carts`,
                        ),
                        reservationBadge(
                            reserved.inOrders,
                            reservationClasses.inOrders,
                            `${quantityFormatter.format(reserved.inOrders)} reserved in orders waiting for fulfilment`,
                        ),
                        h(
                            'span',
                            {
                                class: [
                                    'font-medium tabular-nums',
                                    { 'text-destructive': !free },
                                ],
                                title: [
                                    ...stocks.map(
                                        (stock) =>
                                            `${placeNames.get(stock.placeId) ?? '—'}: ${quantityFormatter.format(stock.quantity)}`,
                                    ),
                                    `Free to sell: ${quantityFormatter.format(free)}`,
                                ].join('\n'),
                                'data-test': 'product-stock',
                            },
                            quantityFormatter.format(total),
                        ),
                    ],
                );
            },
        },
        {
            id: 'actions',
            header: () => h('div', { class: 'text-right' }, 'Options'),
            cell: ({ row }) => {
                const product = row.original;

                return h('div', { class: 'flex justify-end' }, [
                    h(DropdownMenu, {}, () => [
                        h(DropdownMenuTrigger, { asChild: true }, () =>
                            h(
                                Button,
                                {
                                    variant: 'ghost',
                                    size: 'icon',
                                    'data-test': 'product-row-actions',
                                },
                                () => h(MoreHorizontal, { class: 'h-4 w-4' }),
                            ),
                        ),
                        h(DropdownMenuContent, { align: 'end' }, () => [
                            h(
                                DropdownMenuItem,
                                {
                                    'data-test': 'product-edit-action',
                                    onClick: () => onEdit(product),
                                },
                                () => 'Edit',
                            ),
                            h(
                                DropdownMenuItem,
                                {
                                    'data-test': 'product-delete-action',
                                    variant: 'destructive',
                                    onClick: () => onDelete(product),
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
