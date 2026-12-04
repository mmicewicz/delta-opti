<script setup lang="ts">
type Props = {
    eyebrow?: string;
    title: string;
    description?: string;
};

defineProps<Props>();
</script>

<template>
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div class="max-w-2xl">
            <p
                v-if="eyebrow"
                class="mb-2 text-xs font-bold tracking-[0.2em] text-amber-600 uppercase"
            >
                {{ eyebrow }}
            </p>
            <h2
                class="text-3xl font-black tracking-tight text-slate-950 sm:text-4xl"
            >
                {{ title }}
            </h2>
            <p v-if="description" class="mt-3 text-base text-slate-600">
                {{ description }}
            </p>
        </div>
        <slot name="actions" />
    </div>
</template>
