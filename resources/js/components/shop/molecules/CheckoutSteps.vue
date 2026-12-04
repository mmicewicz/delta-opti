<script setup lang="ts">
import { Check } from '@lucide/vue';
import { computed } from 'vue';
import type { CheckoutStep } from '@/types';

type Props = {
    current: CheckoutStep;
};

const props = defineProps<Props>();

const steps: { key: CheckoutStep; label: string }[] = [
    { key: 'cart', label: 'Cart' },
    { key: 'details', label: 'Your details' },
    { key: 'delivery', label: 'Delivery' },
    { key: 'payment', label: 'Payment' },
];

const currentIndex = computed(() =>
    steps.findIndex((step) => step.key === props.current),
);
</script>

<template>
    <nav aria-label="Checkout progress">
        <ol class="flex flex-wrap items-center gap-x-3 gap-y-2">
            <li
                v-for="(step, index) in steps"
                :key="step.key"
                class="flex items-center gap-3"
                :aria-current="index === currentIndex ? 'step' : undefined"
            >
                <span
                    class="flex size-8 shrink-0 items-center justify-center rounded-full text-sm font-bold"
                    :class="{
                        'bg-slate-900 text-white': index < currentIndex,
                        'bg-amber-400 text-slate-950': index === currentIndex,
                        'bg-slate-100 text-slate-400': index > currentIndex,
                    }"
                >
                    <Check v-if="index < currentIndex" class="size-4" />
                    <template v-else>{{ index + 1 }}</template>
                </span>
                <span
                    class="text-sm font-semibold"
                    :class="
                        index <= currentIndex
                            ? 'text-slate-950'
                            : 'text-slate-400'
                    "
                >
                    {{ step.label }}
                </span>
                <span
                    v-if="index < steps.length - 1"
                    class="hidden h-px w-8 bg-slate-200 sm:block"
                    aria-hidden="true"
                />
            </li>
        </ol>
    </nav>
</template>
