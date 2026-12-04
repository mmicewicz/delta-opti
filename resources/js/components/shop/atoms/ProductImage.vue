<script setup lang="ts">
import { ImageOff } from '@lucide/vue';
import type { HTMLAttributes } from 'vue';
import { cn } from '@/lib/utils';

type Props = {
    src: string | null;
    alt: string;
    tone?: 'light' | 'dark';
    class?: HTMLAttributes['class'];
};

withDefaults(defineProps<Props>(), {
    tone: 'light',
    class: undefined,
});
</script>

<template>
    <div
        :class="
            cn(
                'relative overflow-hidden',
                tone === 'light' ? 'bg-slate-100' : 'bg-white/5',
                $props.class,
            )
        "
    >
        <img
            v-if="src"
            :src="src"
            :alt="alt"
            loading="lazy"
            class="size-full object-cover"
        />
        <div
            v-else
            class="flex size-full items-center justify-center"
            :class="tone === 'light' ? 'text-slate-300' : 'text-white/25'"
            role="img"
            :aria-label="alt"
        >
            <ImageOff class="size-1/4 max-h-24 max-w-24" />
        </div>
    </div>
</template>
