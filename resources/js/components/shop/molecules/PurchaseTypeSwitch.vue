<script setup lang="ts">
import { useHttp } from '@inertiajs/vue3';
import { computed } from 'vue';
import ShopSwitch from '@/components/shop/atoms/ShopSwitch.vue';
import { useShopPreferences } from '@/composables/useShopPreferences';
import { update } from '@/routes/purchase-type';
import type { PurchaseType } from '@/types';

const preferences = useShopPreferences();
const http = useHttp<{ type: PurchaseType }>({ type: 'private' });

const isCompany = computed({
    get: () => preferences.showNet.value,
    set: (company: boolean) => {
        const type: PurchaseType = company ? 'company' : 'private';

        preferences.selectPurchaseType(type);
        http.type = type;
        http.post(update.url()).catch(() => undefined);
    },
});
</script>

<template>
    <div class="inline-flex items-center gap-2 text-sm font-semibold">
        <span :class="isCompany ? 'text-slate-400' : 'text-slate-950'">
            Private
        </span>
        <ShopSwitch v-model="isCompany" label="Buy as a company (net prices)" />
        <span :class="isCompany ? 'text-slate-950' : 'text-slate-400'">
            Company
        </span>
    </div>
</template>
