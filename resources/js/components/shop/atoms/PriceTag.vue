<script setup lang="ts">
import { computed } from 'vue';
import { formatMoney } from '@/composables/useMoney';
import type { ShopPrice } from '@/types';

type Props = {
    price: ShopPrice | null;
    currencyCode: string | null;
    /**
     * Show the net amount, as a company buys; a private buyer sees gross.
     */
    showNet?: boolean;
    /**
     * Add a line saying whether the price includes VAT, and at what rate.
     */
    showVat?: boolean;
    size?: 'md' | 'xl';
    tone?: 'dark' | 'light';
};

const props = withDefaults(defineProps<Props>(), {
    showNet: false,
    showVat: false,
    size: 'md',
    tone: 'dark',
});

/**
 * Only a net amount is labelled: gross is the price a buyer expects, so
 * it carries no note.
 */
const lines = computed(() => {
    if (!props.price || !props.currencyCode) {
        return null;
    }

    const vat = `${props.price.taxRate}% VAT`;
    const converted = props.price.isConverted ? ' · at the NBP rate' : '';

    return props.showNet
        ? {
              main: formatMoney(props.price.net, props.currencyCode),
              mainNote: 'net',
              detail: `excl. ${vat}${converted}`,
          }
        : {
              main: formatMoney(props.price.gross, props.currencyCode),
              mainNote: null,
              detail: `incl. ${vat}${converted}`,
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
                v-if="lines.mainNote"
                class="text-xs font-semibold tracking-normal uppercase"
                :class="tone === 'dark' ? 'text-slate-400' : 'text-white/50'"
            >
                {{ lines.mainNote }}
            </span>
        </span>
        <span
            v-if="showVat"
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
