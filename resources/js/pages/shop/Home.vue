<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import SectionHeading from '@/components/shop/molecules/SectionHeading.vue';
import AboutSection from '@/components/shop/organisms/AboutSection.vue';
import ProductGrid from '@/components/shop/organisms/ProductGrid.vue';
import PromotionSlider from '@/components/shop/organisms/PromotionSlider.vue';
import type { ShopProduct } from '@/types';

type Props = {
    slides: ShopProduct[];
    promotions: ShopProduct[];
    products: ShopProduct[];
};

defineProps<Props>();
</script>

<template>
    <Head title="Home" />

    <PromotionSlider :products="slides" />

    <div class="mx-auto mt-20 w-[90%] max-w-7xl space-y-20">
        <section v-if="promotions.length" class="space-y-10">
            <SectionHeading
                eyebrow="Promotions"
                title="On promotion now"
                description="Special prices while stocks last."
            />
            <ProductGrid :products="promotions" />
        </section>

        <section class="space-y-10">
            <SectionHeading
                eyebrow="Products"
                title="Picked for you"
                description="Hand-picked from our stock and ready to ship."
            />
            <ProductGrid :products="products" />
        </section>

        <AboutSection />
    </div>
</template>
