<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import ShopButton from '@/components/shop/atoms/ShopButton.vue';
import SectionHeading from '@/components/shop/molecules/SectionHeading.vue';
import AboutSection from '@/components/shop/organisms/AboutSection.vue';
import ProductGrid from '@/components/shop/organisms/ProductGrid.vue';
import PromotionSlider from '@/components/shop/organisms/PromotionSlider.vue';
import { useShop } from '@/composables/useShop';
import { home } from '@/routes';
import type { ShopCategory, ShopProduct } from '@/types';

type Props = {
    promotions: ShopProduct[];
    products: ShopProduct[];
    category: Pick<ShopCategory, 'name' | 'slug'> | null;
};

defineProps<Props>();

const shop = useShop();
</script>

<template>
    <Head title="Home" />

    <PromotionSlider
        :products="promotions"
        :currency-code="shop.currency?.code ?? null"
    />

    <div class="mx-auto mt-20 w-[90%] max-w-7xl space-y-20">
        <section id="products" class="scroll-mt-28 space-y-10">
            <SectionHeading
                :eyebrow="category ? 'Category' : 'Products'"
                :title="category ? category.name : 'New in the shop'"
                description="Fresh from our stock and ready to ship."
            >
                <template v-if="category" #actions>
                    <ShopButton
                        :href="`${home.url()}#products`"
                        variant="outline"
                    >
                        All products
                    </ShopButton>
                </template>
            </SectionHeading>
            <ProductGrid
                :products="products"
                :currency-code="shop.currency?.code ?? null"
            />
        </section>

        <AboutSection />
    </div>
</template>
