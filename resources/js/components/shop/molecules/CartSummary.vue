<script setup lang="ts">
import { computed } from 'vue';
import { formatMoney } from '@/composables/useMoney';
import { useShopPreferences } from '@/composables/useShopPreferences';
import type { ShopCartItem } from '@/types';

type Props = {
    items: ShopCartItem[];
    /**
     * List the products with their quantities above the totals.
     */
    showItems?: boolean;
};

const props = withDefaults(defineProps<Props>(), {
    showItems: false,
});

const preferences = useShopPreferences();
const currencyCode = computed(() => preferences.currency.value?.code ?? null);

/**
 * The cart in the buyer's currency; a product without a price in it is
 * left out of the totals.
 */
const lines = computed(() =>
    props.items.map((item) => {
        const price = preferences.priceOf(item.prices);

        return {
            id: item.id,
            name: item.name,
            quantity: item.quantity,
            net: price ? price.net * item.quantity : null,
            gross: price ? price.gross * item.quantity : null,
        };
    }),
);

const totals = computed(() =>
    lines.value.reduce(
        (sum, line) => ({
            net: sum.net + (line.net ?? 0),
            gross: sum.gross + (line.gross ?? 0),
        }),
        { net: 0, gross: 0 },
    ),
);

const unitsCount = computed(() =>
    props.items.reduce((sum, item) => sum + item.quantity, 0),
);

function money(amount: number | null): string {
    return amount === null || !currencyCode.value
        ? '—'
        : formatMoney(amount, currencyCode.value);
}
</script>

<template>
    <aside
        class="flex flex-col gap-5 rounded-3xl bg-slate-50 p-6 ring-1 ring-slate-200"
    >
        <h2 class="text-xl font-black tracking-tight text-slate-950">
            Order summary
        </h2>

        <ul v-if="showItems" class="flex flex-col gap-3 text-sm">
            <li
                v-for="line in lines"
                :key="line.id"
                class="flex items-start justify-between gap-4"
            >
                <span class="text-slate-700">
                    {{ line.name }}
                    <span class="text-slate-400">× {{ line.quantity }}</span>
                </span>
                <span class="shrink-0 font-semibold text-slate-950">
                    {{
                        money(preferences.showNet.value ? line.net : line.gross)
                    }}
                </span>
            </li>
        </ul>

        <dl class="flex flex-col gap-2 border-t border-slate-200 pt-5 text-sm">
            <div class="flex justify-between gap-4">
                <dt class="text-slate-600">
                    Products ({{ unitsCount }}
                    {{ unitsCount === 1 ? 'unit' : 'units' }})
                </dt>
                <dd class="font-semibold text-slate-950">
                    {{ money(totals.net) }} net
                </dd>
            </div>
            <div class="flex justify-between gap-4">
                <dt class="text-slate-600">VAT</dt>
                <dd class="font-semibold text-slate-950">
                    {{ money(totals.gross - totals.net) }}
                </dd>
            </div>
            <div
                class="mt-2 flex items-baseline justify-between gap-4 border-t border-slate-200 pt-4"
            >
                <dt class="font-bold text-slate-950">Total</dt>
                <dd class="text-2xl font-black tracking-tight text-slate-950">
                    {{ money(totals.gross) }}
                </dd>
            </div>
        </dl>

        <div v-if="$slots.default" class="flex flex-col gap-3">
            <slot />
        </div>
    </aside>
</template>
