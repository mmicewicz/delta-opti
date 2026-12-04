<script setup lang="ts" generic="TData, TValue">
import {
    type ColumnDef,
    FlexRender,
    getCoreRowModel,
    getSortedRowModel,
    type SortingState,
    useVueTable,
} from '@tanstack/vue-table';
import { ref } from 'vue';
import {
    Table,
    TableBody,
    TableCell,
    TableEmpty,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';

type Props = {
    columns: ColumnDef<TData, TValue>[];
    data: TData[];
    emptyMessage?: string;
    /** Called when a row is clicked anywhere outside its own controls. */
    onRowClick?: (row: TData) => void;
    /**
     * The sorting of a listing sorted on the server. When given, the table
     * does not sort the rows itself and reports a new sorting instead.
     */
    sorting?: SortingState;
};

const props = withDefaults(defineProps<Props>(), {
    emptyMessage: 'No results.',
    onRowClick: undefined,
    sorting: undefined,
});

const emit = defineEmits<{
    'update:sorting': [value: SortingState];
}>();

const INTERACTIVE_ELEMENTS =
    'a, button, input, select, textarea, label, [role="menuitem"]';

const handleRowClick = (event: MouseEvent, row: TData) => {
    if (
        event.target instanceof Element &&
        event.target.closest(INTERACTIVE_ELEMENTS)
    ) {
        return;
    }

    props.onRowClick?.(row);
};

const localSorting = ref<SortingState>([]);
const sortsOnServer = props.sorting !== undefined;

const table = useVueTable({
    get data() {
        return props.data;
    },
    get columns() {
        return props.columns;
    },
    state: {
        get sorting() {
            return props.sorting ?? localSorting.value;
        },
    },
    manualSorting: sortsOnServer,
    onSortingChange: (updaterOrValue) => {
        const current = props.sorting ?? localSorting.value;
        const next =
            typeof updaterOrValue === 'function'
                ? updaterOrValue(current)
                : updaterOrValue;

        if (sortsOnServer) {
            emit('update:sorting', next);
        } else {
            localSorting.value = next;
        }
    },
    getCoreRowModel: getCoreRowModel(),
    getSortedRowModel: getSortedRowModel(),
});
</script>

<template>
    <Table>
        <TableHeader>
            <TableRow
                v-for="headerGroup in table.getHeaderGroups()"
                :key="headerGroup.id"
            >
                <TableHead
                    v-for="header in headerGroup.headers"
                    :key="header.id"
                >
                    <FlexRender
                        v-if="!header.isPlaceholder"
                        :render="header.column.columnDef.header"
                        :props="header.getContext()"
                    />
                </TableHead>
            </TableRow>
        </TableHeader>
        <TableBody>
            <template v-if="table.getRowModel().rows.length">
                <TableRow
                    v-for="row in table.getRowModel().rows"
                    :key="row.id"
                    :class="{ 'cursor-pointer': onRowClick }"
                    @click="handleRowClick($event, row.original)"
                >
                    <TableCell
                        v-for="cell in row.getVisibleCells()"
                        :key="cell.id"
                    >
                        <FlexRender
                            :render="cell.column.columnDef.cell"
                            :props="cell.getContext()"
                        />
                    </TableCell>
                </TableRow>
            </template>

            <TableEmpty v-else :colspan="columns.length">
                {{ emptyMessage }}
            </TableEmpty>
        </TableBody>
    </Table>
</template>
