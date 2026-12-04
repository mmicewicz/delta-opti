<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import SectionHeading from '@/components/shop/molecules/SectionHeading.vue';
import AboutSection from '@/components/shop/organisms/AboutSection.vue';
import ProductGrid from '@/components/shop/organisms/ProductGrid.vue';
import PromotionSlider from '@/components/shop/organisms/PromotionSlider.vue';
import type { ShopProduct } from '@/types';

type Props = {
    promotions: ShopProduct[];
    products: ShopProduct[];
};

defineProps<Props>();
</script>

<template>
    <Head title="Home" />

    <PromotionSlider :products="promotions" />

    <div class="mx-auto mt-20 w-[90%] max-w-7xl space-y-20">
        <section class="space-y-10">
            <SectionHeading
                eyebrow="Products"
                title="New in the shop"
                description="Fresh from our stock and ready to ship."
            />
            <ProductGrid :products="products" />
        </section>

        <AboutSection />
    </div>
</template>
