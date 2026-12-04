<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import PriceTag from '@/components/shop/atoms/PriceTag.vue';
import ProductImage from '@/components/shop/atoms/ProductImage.vue';
import ShopBadge from '@/components/shop/atoms/ShopBadge.vue';
import ShopButton from '@/components/shop/atoms/ShopButton.vue';
import AddToCartButton from '@/components/shop/molecules/AddToCartButton.vue';
import { useShop } from '@/composables/useShop';
import { productUrl } from '@/lib/shop';
import type { ShopProduct } from '@/types';

type Props = {
    product: ShopProduct;
};

const props = defineProps<Props>();

const shop = useShop();
const detailsUrl = computed(() => productUrl(props.product));
</script>

<template>
    <article
        class="group flex flex-col overflow-hidden rounded-3xl bg-white ring-1 ring-slate-200 transition-shadow hover:shadow-xl hover:shadow-slate-900/5"
    >
        <Link :href="detailsUrl" class="relative block" tabindex="-1">
            <ProductImage
                :src="product.imageUrl"
                :alt="product.name"
                class="aspect-4/3 transition-transform duration-500 group-hover:scale-[1.03]"
            />
            <ShopBadge v-if="product.isPromotion" class="absolute top-4 left-4">
                Promotion
            </ShopBadge>
        </Link>

        <div class="flex flex-1 flex-col gap-4 p-5">
            <h3 class="line-clamp-2 text-lg leading-snug font-bold">
                <Link
                    :href="detailsUrl"
                    class="text-slate-950 hover:text-amber-600"
                >
                    {{ product.name }}
                </Link>
            </h3>

            <PriceTag
                :price="product.price"
                :currency-code="shop.currency?.code ?? null"
                :show-net="shop.purchaseType === 'company'"
                class="mt-auto"
            />

            <div class="flex flex-wrap gap-2">
                <AddToCartButton
                    :product-id="product.id"
                    :disabled="!product.price"
                    size="sm"
                    class="flex-1"
                />
                <ShopButton :href="detailsUrl" variant="outline" size="sm">
                    Details
                </ShopButton>
            </div>
        </div>
    </article>
</template>
