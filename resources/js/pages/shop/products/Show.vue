<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import PriceTag from '@/components/shop/atoms/PriceTag.vue';
import ProductImage from '@/components/shop/atoms/ProductImage.vue';
import QuantityInput from '@/components/shop/atoms/QuantityInput.vue';
import ShopBadge from '@/components/shop/atoms/ShopBadge.vue';
import StockStatus from '@/components/shop/atoms/StockStatus.vue';
import AddToCartButton from '@/components/shop/molecules/AddToCartButton.vue';
import { useShopPreferences } from '@/composables/useShopPreferences';
import { show } from '@/routes/categories';
import type { ShopProductDetails } from '@/types';

type Props = {
    product: ShopProductDetails;
};

const props = defineProps<Props>();

const preferences = useShopPreferences();
const price = computed(() => preferences.priceOf(props.product.prices));
const canBuy = computed(
    () => props.product.prices.length > 0 && props.product.stock > 0,
);
const quantity = ref(1);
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
                    v-if="product.category"
                    :href="show(product.category.slug)"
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
                :price="price"
                :currency-code="preferences.currency.value?.code ?? null"
                :show-net="preferences.showNet.value"
                size="xl"
            />

            <StockStatus :stock="product.stock" />

            <div class="flex flex-wrap items-center gap-3">
                <QuantityInput
                    v-model="quantity"
                    :max="Math.max(product.stock, 1)"
                    :disabled="!canBuy"
                />
                <AddToCartButton
                    :product-id="product.id"
                    :quantity="quantity"
                    :disabled="!canBuy"
                    size="lg"
                />
            </div>

            <p
                v-if="product.description"
                class="leading-relaxed whitespace-pre-line text-slate-600"
            >
                {{ product.description }}
            </p>
        </div>
    </article>
</template>
