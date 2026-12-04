<script setup lang="ts">
import { PackageOpen } from '@lucide/vue';
import ProductCard from '@/components/shop/molecules/ProductCard.vue';
import type { ShopProduct } from '@/types';

type Props = {
    products: ShopProduct[];
    currencyCode: string | null;
};

defineProps<Props>();
</script>

<template>
    <div
        v-if="products.length"
        class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4"
    >
        <ProductCard
            v-for="product in products"
            :key="product.id"
            :product="product"
            :currency-code="currencyCode"
        />
    </div>
    <div
        v-else
        class="flex flex-col items-center gap-3 rounded-3xl border border-dashed border-slate-300 px-6 py-16 text-center text-slate-500"
    >
        <PackageOpen class="size-10 text-slate-300" />
        <p class="font-semibold">No products here yet.</p>
    </div>
</template>
