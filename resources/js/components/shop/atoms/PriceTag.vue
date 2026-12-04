<script setup lang="ts">
import { formatMoney } from '@/composables/useMoney';
import type { ShopPrice } from '@/types';

type Props = {
    price: ShopPrice | null;
    currencyCode: string | null;
    size?: 'md' | 'xl';
    tone?: 'dark' | 'light';
};

withDefaults(defineProps<Props>(), {
    size: 'md',
    tone: 'dark',
});
</script>

<template>
    <div v-if="price && currencyCode" class="flex flex-col">
        <span
            class="leading-none font-black tracking-tight"
            :class="[
                size === 'xl' ? 'text-4xl sm:text-5xl' : 'text-xl',
                tone === 'dark' ? 'text-slate-950' : 'text-white',
            ]"
        >
            {{ formatMoney(price.gross, currencyCode) }}
        </span>
        <span
            class="mt-1 text-xs"
            :class="tone === 'dark' ? 'text-slate-500' : 'text-white/60'"
        >
            {{ formatMoney(price.net, currencyCode) }} net +
            {{ price.taxRate }}% VAT
        </span>
    </div>
    <span
        v-else
        class="text-sm font-medium"
        :class="tone === 'dark' ? 'text-slate-500' : 'text-white/60'"
    >
        Price unavailable
    </span>
</template>
