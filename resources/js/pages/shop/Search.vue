<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { computed } from 'vue';
import ProductSearchForm from '@/components/shop/molecules/ProductSearchForm.vue';
import SectionHeading from '@/components/shop/molecules/SectionHeading.vue';
import ShopPagination from '@/components/shop/molecules/ShopPagination.vue';
import ProductGrid from '@/components/shop/organisms/ProductGrid.vue';
import { search as searchRoute } from '@/routes';
import type { Paginated, ShopProduct } from '@/types';

type Props = {
    search: string;
    products: Paginated<ShopProduct> | null;
};

const props = defineProps<Props>();

const description = computed(() => {
    if (props.products === null) {
        return 'Type a product name or its SKU.';
    }

    const count = props.products.total;

    return `${count} ${count === 1 ? 'product matches' : 'products match'} “${props.search}”.`;
});

function pageUrl(page: number): string {
    return searchRoute.url({
        query: page > 1 ? { q: props.search, page } : { q: props.search },
    });
}
</script>

<template>
    <Head :title="search ? `Search: ${search}` : 'Search'" />

    <div class="mx-auto w-[90%] max-w-7xl space-y-10">
        <SectionHeading
            eyebrow="Search"
            :title="search ? `Results for “${search}”` : 'Find a product'"
            :description="description"
        />
        <ProductSearchForm
            :key="search"
            :initial-search="search"
            :autofocus="products === null"
            class="max-w-xl"
        />
        <template v-if="products">
            <ProductGrid
                :products="products.data"
                empty-message="No product matches this search."
            />
            <ShopPagination
                :current-page="products.current_page"
                :last-page="products.last_page"
                :page-url="pageUrl"
            />
        </template>
    </div>
</template>
