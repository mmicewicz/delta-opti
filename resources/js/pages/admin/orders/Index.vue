<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { ChevronLeft, ChevronRight, Search } from '@lucide/vue';
import type { SortingState } from '@tanstack/vue-table';
import { useDebounceFn } from '@vueuse/core';
import { computed, ref } from 'vue';
import OrderDeleteDialog from '@/components/admin/OrderDeleteDialog.vue';
import OrderDetailsDialog from '@/components/admin/OrderDetailsDialog.vue';
import OrderFulfilmentDialog from '@/components/admin/OrderFulfilmentDialog.vue';
import DataTable from '@/components/DataTable.vue';
import Heading from '@/components/Heading.vue';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardFooter,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { sortingParams, toSortingState } from '@/lib/sorting';
import type { ListSorting } from '@/lib/sorting';
import { index } from '@/routes/admin/orders';
import type { OrderListItem, OrderStatusOption, Paginated } from '@/types';
import { createColumns } from './columns';

type Props = {
    orders: Paginated<OrderListItem>;
    filters: ListSorting & { search: string };
    statuses: OrderStatusOption[];
};

const props = defineProps<Props>();

const search = ref(props.filters.search);
const sorting = computed(() => toSortingState(props.filters));

const visit = (searchValue: string, sortingValue: SortingState) => {
    router.get(
        index.url(),
        {
            ...(searchValue.trim() ? { search: searchValue.trim() } : {}),
            ...sortingParams(sortingValue),
        },
        {
            only: ['orders', 'filters'],
            preserveState: true,
            preserveScroll: true,
            replace: true,
        },
    );
};

const runSearch = useDebounceFn(
    (value: string) => visit(value, sorting.value),
    300,
);

const updateSorting = (value: SortingState) => visit(search.value, value);

const updateSearch = (value: string | number) => {
    search.value = String(value);
    runSearch(search.value);
};

const detailsDialogOpen = ref(false);
const deleteDialogOpen = ref(false);
const fulfilmentDialogOpen = ref(false);
const orderFulfillingId = ref<number | null>(null);
const orderShownId = ref<number | null>(null);
const orderDeleting = ref<OrderListItem | null>(null);

const openDetailsDialog = (order: OrderListItem) => {
    orderShownId.value = order.id;
    detailsDialogOpen.value = true;
};

const openFulfilmentDialog = (order: OrderListItem) => {
    orderFulfillingId.value = order.id;
    fulfilmentDialogOpen.value = true;
};

const openDeleteDialog = (order: OrderListItem) => {
    orderDeleting.value = order;
    deleteDialogOpen.value = true;
};

const columns = createColumns({
    onShow: openDetailsDialog,
    onFulfil: openFulfilmentDialog,
    onDelete: openDeleteDialog,
});
</script>

<template>
    <Head title="Orders" />

    <div class="flex flex-col space-y-6 p-4">
        <Heading
            title="Orders"
            description="Orders placed by buyers, with the products, prices and status"
        />

        <Card>
            <CardHeader>
                <CardTitle>Orders</CardTitle>
            </CardHeader>
            <CardContent class="space-y-4">
                <div class="relative w-full sm:max-w-xl">
                    <Search
                        class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
                    />
                    <Input
                        type="search"
                        class="pl-9"
                        placeholder="Search by order number, buyer name or email"
                        data-test="order-search-input"
                        :model-value="search"
                        @update:model-value="updateSearch"
                    />
                </div>

                <DataTable
                    :columns="columns"
                    :data="orders.data"
                    :sorting="sorting"
                    :on-row-click="openDetailsDialog"
                    @update:sorting="updateSorting"
                    :empty-message="
                        filters.search
                            ? 'No orders match your search.'
                            : 'No orders found.'
                    "
                />
            </CardContent>
            <CardFooter
                v-if="orders.last_page > 1"
                class="flex items-center justify-between gap-2"
            >
                <span class="text-sm text-muted-foreground">
                    {{ orders.from }}–{{ orders.to }} of {{ orders.total }}
                </span>
                <div class="flex gap-2">
                    <Button
                        variant="outline"
                        size="sm"
                        :disabled="!orders.prev_page_url"
                        :as="orders.prev_page_url ? Link : 'button'"
                        :href="orders.prev_page_url ?? undefined"
                        preserve-scroll
                        preserve-state
                    >
                        <ChevronLeft /> Previous
                    </Button>
                    <Button
                        variant="outline"
                        size="sm"
                        :disabled="!orders.next_page_url"
                        :as="orders.next_page_url ? Link : 'button'"
                        :href="orders.next_page_url ?? undefined"
                        preserve-scroll
                        preserve-state
                    >
                        Next <ChevronRight />
                    </Button>
                </div>
            </CardFooter>
        </Card>
    </div>

    <OrderDetailsDialog
        v-model:open="detailsDialogOpen"
        :order-id="orderShownId"
        :statuses="statuses"
    />

    <OrderFulfilmentDialog
        v-model:open="fulfilmentDialogOpen"
        :order-id="orderFulfillingId"
    />

    <OrderDeleteDialog v-model:open="deleteDialogOpen" :order="orderDeleting" />
</template>
