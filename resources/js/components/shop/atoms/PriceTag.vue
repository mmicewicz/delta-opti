<script setup lang="ts">
import { computed } from 'vue';
import { formatMoney } from '@/composables/useMoney';
import type { ShopPrice } from '@/types';

type Props = {
    price: ShopPrice | null;
    currencyCode: string | null;
    /**
     * Show the net amount first, as a company buys.
     */
    showNet?: boolean;
    size?: 'md' | 'xl';
    tone?: 'dark' | 'light';
};

const props = withDefaults(defineProps<Props>(), {
    showNet: false,
    size: 'md',
    tone: 'dark',
});

const lines = computed(() => {
    if (!props.price || !props.currencyCode) {
        return null;
    }

    const net = formatMoney(props.price.net, props.currencyCode);
    const gross = formatMoney(props.price.gross, props.currencyCode);
    const vat = `${props.price.taxRate}% VAT`;
    const converted = props.price.isConverted ? ' · at the NBP rate' : '';

    return props.showNet
        ? {
              main: net,
              mainNote: 'net',
              detail: `${gross} gross incl. ${vat}${converted}`,
          }
        : {
              main: gross,
              mainNote: 'gross',
              detail: `${net} net + ${vat}${converted}`,
          };
});
</script>

<template>
    <div v-if="lines" class="flex flex-col">
        <span
            class="flex items-baseline gap-2 leading-none font-black tracking-tight"
            :class="[
                size === 'xl' ? 'text-4xl sm:text-5xl' : 'text-xl',
                tone === 'dark' ? 'text-slate-950' : 'text-white',
            ]"
        >
            {{ lines.main }}
            <span
                class="text-xs font-semibold tracking-normal uppercase"
                :class="tone === 'dark' ? 'text-slate-400' : 'text-white/50'"
            >
                {{ lines.mainNote }}
            </span>
        </span>
        <span
            class="mt-1 text-xs"
            :class="tone === 'dark' ? 'text-slate-500' : 'text-white/60'"
        >
            {{ lines.detail }}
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
