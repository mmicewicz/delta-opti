<script setup lang="ts">
import { ChevronDown } from '@lucide/vue';
import { router } from '@inertiajs/vue3';
import { update } from '@/routes/currency';
import type { DefaultCurrency, PriceCurrency } from '@/types';

type Props = {
    currencies: PriceCurrency[];
    currency: DefaultCurrency | null;
};

defineProps<Props>();

function selectCurrency(event: Event): void {
    const currencyId = Number((event.target as HTMLSelectElement).value);

    router.post(
        update.url(),
        { currency_id: currencyId },
        { preserveScroll: true },
    );
}
</script>

<template>
    <label v-if="currencies.length > 1" class="relative inline-flex">
        <span class="sr-only">Currency</span>
        <select
            :value="currency?.id"
            class="h-11 cursor-pointer appearance-none rounded-full border border-slate-200 bg-white pr-9 pl-4 text-sm font-semibold text-slate-900 transition-colors hover:border-slate-400 focus-visible:ring-2 focus-visible:ring-amber-400 focus-visible:outline-none"
            @change="selectCurrency"
        >
            <option
                v-for="option in currencies"
                :key="option.id"
                :value="option.id"
            >
                {{ option.code }}
            </option>
        </select>
        <ChevronDown
            class="pointer-events-none absolute top-1/2 right-3 size-4 -translate-y-1/2 text-slate-500"
        />
    </label>
</template>
