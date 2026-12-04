<script setup lang="ts">
type Props = {
    stock: number;
};

defineProps<Props>();
</script>

<template>
    <p
        class="inline-flex items-center gap-2 text-sm font-semibold"
        :class="stock > 0 ? 'text-emerald-700' : 'text-red-600'"
    >
        <span
            class="size-2.5 rounded-full"
            :class="stock > 0 ? 'bg-emerald-500' : 'bg-red-500'"
            aria-hidden="true"
        />
        <template v-if="stock > 0">
            Available: {{ stock }} {{ stock === 1 ? 'unit' : 'units' }}
        </template>
        <template v-else>Not available</template>
    </p>
</template>
