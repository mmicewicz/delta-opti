<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import PriceTag from '@/components/shop/atoms/PriceTag.vue';
import ProductImage from '@/components/shop/atoms/ProductImage.vue';
import ShopBadge from '@/components/shop/atoms/ShopBadge.vue';
import AddToCartButton from '@/components/shop/molecules/AddToCartButton.vue';
import { useShop } from '@/composables/useShop';
import { home } from '@/routes';
import type { ShopProductDetails } from '@/types';

type Props = {
    product: ShopProductDetails;
};

const props = defineProps<Props>();

const shop = useShop();

const categoryHref = computed(() =>
    props.product.category
        ? `${home.url({ query: { category: props.product.category.slug } })}#products`
        : null,
);
</script>

<template>
    <Head :title="product.name" />

    <article
        class="mx-auto grid w-[90%] max-w-7xl gap-10 lg:grid-cols-2 lg:gap-16"
    >
        <ProductImage
            :src="product.imageUrl"
            :alt="product.name"
            class="aspect-square rounded-[2rem]"
        />

        <div class="flex flex-col items-start gap-6 lg:py-6">
            <div class="flex flex-wrap items-center gap-3">
                <ShopBadge v-if="product.isPromotion">Promotion</ShopBadge>
                <Link
                    v-if="product.category && categoryHref"
                    :href="categoryHref"
                    class="text-sm font-semibold text-slate-500 hover:text-slate-950"
                >
                    {{ product.category.name }}
                </Link>
            </div>

            <h1
                class="text-4xl font-black tracking-tight text-slate-950 sm:text-5xl"
            >
                {{ product.name }}
            </h1>
            <p class="text-sm text-slate-500">SKU: {{ product.sku }}</p>

            <PriceTag
                :price="product.price"
                :currency-code="shop.currency?.code ?? null"
                size="xl"
            />

            <AddToCartButton
                :product-id="product.id"
                :disabled="!product.price"
                size="lg"
            />

            <p
                v-if="product.description"
                class="leading-relaxed whitespace-pre-line text-slate-600"
            >
                {{ product.description }}
            </p>
        </div>
    </article>
</template>
