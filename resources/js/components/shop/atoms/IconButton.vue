<script setup lang="ts">
import type { HTMLAttributes } from 'vue';
import { cn } from '@/lib/utils';

type Props = {
    label: string;
    variant?: 'light' | 'glass';
    class?: HTMLAttributes['class'];
};

withDefaults(defineProps<Props>(), {
    variant: 'light',
    class: undefined,
});
</script>

<template>
    <button
        type="button"
        :aria-label="label"
        :title="label"
        :class="
            cn(
                'inline-flex size-11 shrink-0 items-center justify-center rounded-full transition-colors focus-visible:ring-2 focus-visible:ring-amber-400 focus-visible:outline-none',
                variant === 'light'
                    ? 'text-slate-800 hover:bg-slate-100'
                    : 'bg-white/10 text-white backdrop-blur hover:bg-white/20',
                $props.class,
            )
        "
    >
        <slot />
    </button>
</template>
