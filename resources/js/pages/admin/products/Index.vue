<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { ChevronLeft, ChevronRight, Plus, Search } from '@lucide/vue';
import type { SortingState } from '@tanstack/vue-table';
import { useDebounceFn, useLocalStorage } from '@vueuse/core';
import { computed, ref } from 'vue';
import ProductDeleteDialog from '@/components/admin/ProductDeleteDialog.vue';
import ProductFormDialog from '@/components/admin/ProductFormDialog.vue';
import DataTable from '@/components/DataTable.vue';
import Heading from '@/components/Heading.vue';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardAction,
    CardContent,
    CardFooter,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Switch } from '@/components/ui/switch';
import { sortingParams, toSortingState } from '@/lib/sorting';
import type { ListSorting } from '@/lib/sorting';
import { index } from '@/routes/admin/products';
import { useMoney } from '@/composables/useMoney';
import type {
    Category,
    Paginated,
    Place,
    PriceCurrency,
    Product,
    Tax,
} from '@/types';
import type { PriceType } from './columns';
import { createColumns } from './columns';

type Props = {
    products: Paginated<Product>;
    filters: ListSorting & { search: string };
    places: Place[];
    taxes: Tax[];
    currencies: PriceCurrency[];
    categories: Category[];
};

const props = defineProps<Props>();

const { defaultCurrency } = useMoney();

const search = ref(props.filters.search);

/**
 * Whether the list shows net or gross prices; remembered in the browser.
 */
const priceType = useLocalStorage<PriceType>(
    'admin.products.price-type',
    'net',
);

const showGross = computed({
    get: () => priceType.value === 'gross',
    set: (value: boolean) => {
        priceType.value = value ? 'gross' : 'net';
    },
});
const formDialogOpen = ref(false);
const deleteDialogOpen = ref(false);
const productEditing = ref<Product | null>(null);
const productDeleting = ref<Product | null>(null);

const sorting = computed(() => toSortingState(props.filters));

const visit = (searchValue: string, sortingValue: SortingState) => {
    router.get(
        index.url(),
        {
            ...(searchValue.trim() ? { search: searchValue.trim() } : {}),
            ...sortingParams(sortingValue),
        },
        {
            only: ['products', 'filters'],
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

const openCreateDialog = () => {
    productEditing.value = null;
    formDialogOpen.value = true;
};

const openEditDialog = (product: Product) => {
    productEditing.value = product;
    formDialogOpen.value = true;
};

const openDeleteDialog = (product: Product) => {
    productDeleting.value = product;
    deleteDialogOpen.value = true;
};

const columns = computed(() =>
    createColumns({
        places: props.places,
        categories: props.categories,
        defaultCurrency: defaultCurrency.value,
        priceType: priceType.value,
        onEdit: openEditDialog,
        onDelete: openDeleteDialog,
    }),
);
</script>

<template>
    <Head title="Products" />

    <div class="flex flex-col space-y-6 p-4">
        <Heading
            title="Products"
            description="Manage the product catalogue, its prices and stock in each place"
        />

        <Card>
            <CardHeader>
                <CardTitle>Products</CardTitle>
                <CardAction>
                    <Button
                        data-test="product-add-button"
                        @click="openCreateDialog"
                    >
                        <Plus /> Add product
                    </Button>
                </CardAction>
            </CardHeader>
            <CardContent class="space-y-4">
                <div
                    class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between"
                >
                    <div class="relative w-full sm:max-w-xl">
                        <Search
                            class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
                        />
                        <Input
                            type="search"
                            class="pl-9"
                            placeholder="Search by name or SKU"
                            data-test="product-search-input"
                            :model-value="search"
                            @update:model-value="updateSearch"
                        />
                    </div>

                    <div class="flex items-center gap-2 text-sm">
                        <button
                            type="button"
                            class="transition-colors"
                            :class="
                                showGross
                                    ? 'text-muted-foreground hover:text-foreground'
                                    : 'font-medium'
                            "
                            @click="showGross = false"
                        >
                            Net
                        </button>
                        <Switch
                            v-model="showGross"
                            aria-label="Show gross prices"
                            data-test="product-price-type-switch"
                        />
                        <button
                            type="button"
                            class="transition-colors"
                            :class="
                                showGross
                                    ? 'font-medium'
                                    : 'text-muted-foreground hover:text-foreground'
                            "
                            @click="showGross = true"
                        >
                            Gross
                        </button>
                    </div>
                </div>

                <DataTable
                    :columns="columns"
                    :data="products.data"
                    :sorting="sorting"
                    :on-row-click="openEditDialog"
                    @update:sorting="updateSorting"
                    :empty-message="
                        filters.search
                            ? 'No products match your search.'
                            : 'No products found.'
                    "
                />
            </CardContent>
            <CardFooter
                v-if="products.last_page > 1"
                class="flex items-center justify-between gap-2"
            >
                <span class="text-sm text-muted-foreground">
                    {{ products.from }}–{{ products.to }} of
                    {{ products.total }}
                </span>
                <div class="flex gap-2">
                    <Button
                        variant="outline"
                        size="sm"
                        :disabled="!products.prev_page_url"
                        :as="products.prev_page_url ? Link : 'button'"
                        :href="products.prev_page_url ?? undefined"
                        preserve-scroll
                        preserve-state
                    >
                        <ChevronLeft /> Previous
                    </Button>
                    <Button
                        variant="outline"
                        size="sm"
                        :disabled="!products.next_page_url"
                        :as="products.next_page_url ? Link : 'button'"
                        :href="products.next_page_url ?? undefined"
                        preserve-scroll
                        preserve-state
                    >
                        Next <ChevronRight />
                    </Button>
                </div>
            </CardFooter>
        </Card>
    </div>

    <ProductFormDialog
        v-model:open="formDialogOpen"
        :product="productEditing"
        :places="places"
        :taxes="taxes"
        :currencies="currencies"
        :categories="categories"
    />

    <ProductDeleteDialog
        v-model:open="deleteDialogOpen"
        :product="productDeleting"
    />
</template>
