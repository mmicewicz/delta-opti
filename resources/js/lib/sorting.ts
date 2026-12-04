import type { HeaderContext, SortingState } from '@tanstack/vue-table';
import { ArrowDown, ArrowUp, ArrowUpDown } from '@lucide/vue';
import { h } from 'vue';
import { Button } from '@/components/ui/button';

export type SortDirection = 'asc' | 'desc';

/**
 * The sorting of a listing sorted on the server, as the page receives it
 * in its filters: the key of the sorted column, if any, and the direction.
 */
export type ListSorting = {
    sort: string | null;
    direction: SortDirection;
};

/**
 * Render a column header that toggles the sorting of its column, showing
 * the current direction.
 */
export function sortableHeader(
    label: string,
    { alignRight = false }: { alignRight?: boolean } = {},
) {
    return <TData, TValue>({ column }: HeaderContext<TData, TValue>) => {
        const sorted = column.getIsSorted();
        const icon =
            sorted === 'asc'
                ? ArrowUp
                : sorted === 'desc'
                  ? ArrowDown
                  : ArrowUpDown;

        const button = h(
            Button,
            {
                variant: 'ghost',
                size: 'sm',
                class: alignRight ? '-mr-3' : '-ml-3',
                onClick: () => column.toggleSorting(sorted === 'asc'),
            },
            () => [label, h(icon, { class: 'ml-2 h-4 w-4' })],
        );

        return alignRight
            ? h('div', { class: 'flex justify-end' }, [button])
            : button;
    };
}

/**
 * Turn the sorting the server reports into the table's sorting state.
 */
export function toSortingState({ sort, direction }: ListSorting): SortingState {
    return sort ? [{ id: sort, desc: direction === 'desc' }] : [];
}

/**
 * Turn the table's sorting state into the query parameters of the listing.
 */
export function sortingParams(
    sorting: SortingState,
): { sort: string; direction: SortDirection } | Record<string, never> {
    const [column] = sorting;

    return column
        ? { sort: column.id, direction: column.desc ? 'desc' : 'asc' }
        : {};
}
