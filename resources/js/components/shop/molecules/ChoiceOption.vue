<script setup lang="ts">
import { CircleCheck } from '@lucide/vue';
import type { CheckoutOption } from '@/types';

type Props = {
    name: string;
    option: CheckoutOption;
};

defineProps<Props>();

const model = defineModel<number | null>({ default: null });
</script>

<template>
    <label
        class="flex cursor-pointer items-center gap-4 rounded-3xl bg-white p-4 ring-1 transition-shadow has-focus-visible:ring-2 has-focus-visible:ring-amber-400"
        :class="
            model === option.id
                ? 'ring-2 ring-slate-900'
                : 'ring-slate-200 hover:shadow-lg hover:shadow-slate-900/5'
        "
    >
        <input
            v-model="model"
            type="radio"
            :name="name"
            :value="option.id"
            class="sr-only"
        />
        <span
            class="flex h-12 w-20 shrink-0 items-center justify-center overflow-hidden rounded-2xl bg-slate-50 p-2"
        >
            <img
                :src="option.logoUrl"
                :alt="`${option.name} logo`"
                class="max-h-full max-w-full object-contain"
            />
        </span>
        <span class="flex-1 font-semibold text-slate-950">
            {{ option.name }}
        </span>
        <CircleCheck
            class="size-6 shrink-0"
            :class="model === option.id ? 'text-slate-900' : 'text-slate-200'"
        />
    </label>
</template>
