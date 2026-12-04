<script setup lang="ts">
import { ShoppingBag } from '@lucide/vue';
import { computed } from 'vue';

type Props = {
    count: number;
};

const props = defineProps<Props>();

const label = computed(() =>
    props.count === 1 ? 'Cart: 1 item' : `Cart: ${props.count} items`,
);
</script>

<template>
    <span
        class="relative inline-flex size-11 shrink-0 items-center justify-center rounded-full bg-slate-900 text-white"
        role="status"
        :aria-label="label"
        :title="label"
    >
        <ShoppingBag class="size-5" />
        <span
            v-if="count > 0"
            class="absolute -top-1 -right-1 flex h-5 min-w-5 items-center justify-center rounded-full bg-amber-400 px-1 text-[11px] font-bold text-slate-950 ring-2 ring-white"
        >
            {{ count > 99 ? '99+' : count }}
        </span>
    </span>
</template>
