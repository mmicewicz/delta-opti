<script setup lang="ts">
import { Minus, Plus } from '@lucide/vue';
import {
    NumberFieldDecrement,
    NumberFieldIncrement,
    NumberFieldInput,
    NumberFieldRoot,
} from 'reka-ui';

type Props = {
    max?: number;
    disabled?: boolean;
};

withDefaults(defineProps<Props>(), {
    max: undefined,
    disabled: false,
});

const model = defineModel<number>({ default: 1 });
</script>

<template>
    <NumberFieldRoot
        v-model="model"
        :min="1"
        :max="max"
        :step="1"
        :disabled="disabled"
        :format-options="{ maximumFractionDigits: 0, useGrouping: false }"
        class="inline-flex h-13 items-center rounded-full border border-slate-200 bg-white data-disabled:opacity-50"
    >
        <NumberFieldDecrement
            aria-label="Decrease quantity"
            class="flex size-13 items-center justify-center rounded-full text-slate-700 transition-colors hover:bg-slate-100 disabled:pointer-events-none disabled:opacity-40"
        >
            <Minus class="size-4" />
        </NumberFieldDecrement>
        <NumberFieldInput
            aria-label="Quantity"
            class="w-12 bg-transparent text-center text-base font-bold text-slate-950 outline-none"
        />
        <NumberFieldIncrement
            aria-label="Increase quantity"
            class="flex size-13 items-center justify-center rounded-full text-slate-700 transition-colors hover:bg-slate-100 disabled:pointer-events-none disabled:opacity-40"
        >
            <Plus class="size-4" />
        </NumberFieldIncrement>
    </NumberFieldRoot>
</template>
