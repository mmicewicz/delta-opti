<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { computed } from 'vue';
import ShopSelect from '@/components/shop/atoms/ShopSelect.vue';
import { update } from '@/routes/currency';
import type { DefaultCurrency, PriceCurrency } from '@/types';

type Props = {
    currencies: PriceCurrency[];
    currency: DefaultCurrency | null;
};

const props = defineProps<Props>();

const options = computed(() =>
    props.currencies.map((option) => ({
        value: option.id,
        label: option.code,
    })),
);

const selectedCurrencyId = computed({
    get: () => props.currency?.id,
    set: (currencyId) => {
        if (currencyId === undefined || currencyId === props.currency?.id) {
            return;
        }

        router.post(
            update.url(),
            { currency_id: currencyId },
            { preserveScroll: true },
        );
    },
});
</script>

<template>
    <ShopSelect
        v-if="currencies.length > 1"
        v-model="selectedCurrencyId"
        :options="options"
        label="Currency"
    />
</template>
