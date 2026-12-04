<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import SectionHeading from '@/components/shop/molecules/SectionHeading.vue';
import ShopPagination from '@/components/shop/molecules/ShopPagination.vue';
import ProductGrid from '@/components/shop/organisms/ProductGrid.vue';
import { show } from '@/routes/categories';
import type { Paginated, ShopCategory, ShopProduct } from '@/types';

type Props = {
    category: Pick<ShopCategory, 'name' | 'slug'>;
    products: Paginated<ShopProduct>;
};

const props = defineProps<Props>();

function pageUrl(page: number): string {
    return show.url(props.category.slug, {
        query: page > 1 ? { page } : {},
    });
}
</script>

<template>
    <Head :title="category.name" />

    <div class="mx-auto w-[90%] max-w-7xl space-y-10">
        <SectionHeading
            eyebrow="Category"
            :title="category.name"
            :description="`${products.total} ${products.total === 1 ? 'product' : 'products'} ready to ship.`"
        />
        <ProductGrid :products="products.data" />
        <ShopPagination
            :current-page="products.current_page"
            :last-page="products.last_page"
            :page-url="pageUrl"
        />
    </div>
</template>
