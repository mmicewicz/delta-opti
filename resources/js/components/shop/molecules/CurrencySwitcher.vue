<script setup lang="ts">
import { useHttp } from '@inertiajs/vue3';
import { computed } from 'vue';
import ShopSelect from '@/components/shop/atoms/ShopSelect.vue';
import { useShop } from '@/composables/useShop';
import { useShopPreferences } from '@/composables/useShopPreferences';
import { update } from '@/routes/currency';

const shop = useShop();
const preferences = useShopPreferences();
const http = useHttp({ currency_id: 0 });

const options = computed(() =>
    shop.value.currencies.map((option) => ({
        value: option.id,
        label: option.code,
    })),
);

/**
 * Prices switch at once in the page; the choice is saved in the
 * background so it is kept on the next visit.
 */
const selectedCurrencyId = computed({
    get: () => preferences.currency.value?.id,
    set: (currencyId) => {
        if (
            currencyId === undefined ||
            currencyId === preferences.currency.value?.id
        ) {
            return;
        }

        preferences.selectCurrency(currencyId);
        http.currency_id = currencyId;
        http.post(update.url()).catch(() => undefined);
    },
});
</script>

<template>
    <ShopSelect
        v-if="shop.currencies.length > 1"
        v-model="selectedCurrencyId"
        :options="options"
        label="Currency"
    />
</template>
