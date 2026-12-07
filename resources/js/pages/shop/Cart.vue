<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { ShoppingBag } from '@lucide/vue';
import { computed } from 'vue';
import ShopButton from '@/components/shop/atoms/ShopButton.vue';
import CartItemRow from '@/components/shop/molecules/CartItemRow.vue';
import CartSummary from '@/components/shop/molecules/CartSummary.vue';
import CheckoutSteps from '@/components/shop/molecules/CheckoutSteps.vue';
import SectionHeading from '@/components/shop/molecules/SectionHeading.vue';
import { useShopPreferences } from '@/composables/useShopPreferences';
import { home } from '@/routes';
import { create } from '@/routes/checkout';
import type { ShopCartItem } from '@/types';

type Props = {
    items: ShopCartItem[];
};

const props = defineProps<Props>();

const preferences = useShopPreferences();
const hasUnavailableItems = computed(() =>
    props.items.some((item) => preferences.priceOf(item.prices) === null),
);

const description = computed(() =>
    props.items.length === 1
        ? '1 product in your cart.'
        : `${props.items.length} products in your cart.`,
);
</script>

<template>
    <Head title="Cart" />

    <div class="mx-auto w-[90%] max-w-7xl space-y-10">
        <template v-if="items.length > 0">
            <CheckoutSteps current="cart" />
            <SectionHeading
                eyebrow="Your cart"
                title="Cart"
                :description="description"
            />

            <div class="grid items-start gap-8 lg:grid-cols-[1fr_24rem]">
                <div class="flex flex-col gap-4">
                    <CartItemRow
                        v-for="item in items"
                        :key="item.id"
                        :item="item"
                    />
                </div>

                <CartSummary :items="items" class="lg:sticky lg:top-28">
                    <template v-if="hasUnavailableItems">
                        <ShopButton variant="accent" size="lg" disabled>
                            Place an order
                        </ShopButton>
                        <p class="text-center text-sm text-slate-500">
                            Some products are not available in
                            {{ preferences.currency.value?.code }}. Remove them
                            or switch the currency.
                        </p>
                    </template>
                    <ShopButton
                        v-else
                        :href="create.url()"
                        variant="accent"
                        size="lg"
                    >
                        Place an order
                    </ShopButton>
                    <ShopButton :href="home.url()" variant="outline">
                        Back to the shop
                    </ShopButton>
                </CartSummary>
            </div>
        </template>

        <div
            v-else
            class="flex flex-col items-center gap-6 rounded-3xl bg-slate-50 px-6 py-20 text-center ring-1 ring-slate-200"
        >
            <ShoppingBag class="size-12 text-slate-300" />
            <div class="space-y-2">
                <h1 class="text-3xl font-black tracking-tight text-slate-950">
                    Your cart is empty
                </h1>
                <p class="text-slate-600">
                    Add a product to the cart to place an order.
                </p>
            </div>
            <ShopButton :href="home.url()" size="lg"
                >Back to the shop</ShopButton
            >
        </div>
    </div>
</template>
