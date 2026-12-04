<script setup lang="ts">
import { ChevronDown } from '@lucide/vue';
import {
    Collapsible,
    CollapsibleContent,
    CollapsibleTrigger,
} from '@/components/ui/collapsible';

type Props = {
    title: string;
    description?: string;
    /**
     * Mark the section as holding a field with an error, so it is noticed
     * while collapsed.
     */
    invalid?: boolean;
};

withDefaults(defineProps<Props>(), {
    description: undefined,
    invalid: false,
});

const open = defineModel<boolean>('open', { default: true });
</script>

<template>
    <Collapsible
        v-model:open="open"
        class="rounded-3xl bg-white ring-1"
        :class="invalid ? 'ring-red-300' : 'ring-slate-200'"
    >
        <CollapsibleTrigger
            class="flex w-full items-center justify-between gap-4 rounded-3xl px-6 py-5 text-left focus-visible:ring-2 focus-visible:ring-amber-400 focus-visible:outline-none"
        >
            <span class="flex flex-col gap-1">
                <span class="text-lg font-bold text-slate-950">
                    {{ title }}
                </span>
                <span v-if="description" class="text-sm text-slate-500">
                    {{ description }}
                </span>
            </span>
            <ChevronDown
                class="size-5 shrink-0 text-slate-500 transition-transform"
                :class="{ 'rotate-180': open }"
            />
        </CollapsibleTrigger>
        <CollapsibleContent>
            <div class="px-6 pb-6">
                <slot />
            </div>
        </CollapsibleContent>
    </Collapsible>
</template>
