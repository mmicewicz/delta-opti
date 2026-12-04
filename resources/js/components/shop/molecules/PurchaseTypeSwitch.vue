<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { computed } from 'vue';
import ShopSwitch from '@/components/shop/atoms/ShopSwitch.vue';
import { update } from '@/routes/purchase-type';
import type { PurchaseType } from '@/types';

type Props = {
    purchaseType: PurchaseType;
};

const props = defineProps<Props>();

const isCompany = computed({
    get: () => props.purchaseType === 'company',
    set: (company: boolean) => {
        router.post(
            update.url(),
            { type: company ? 'company' : 'private' },
            { preserveScroll: true },
        );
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
