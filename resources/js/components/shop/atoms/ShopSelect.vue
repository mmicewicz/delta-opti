<script setup lang="ts" generic="T extends string | number">
import { Check, ChevronDown } from '@lucide/vue';
import {
    SelectContent,
    SelectIcon,
    SelectItem,
    SelectItemIndicator,
    SelectItemText,
    SelectPortal,
    SelectRoot,
    SelectTrigger,
    SelectValue,
    SelectViewport,
} from 'reka-ui';

type Option = {
    value: T;
    label: string;
};

type Props = {
    options: Option[];
    label: string;
};

defineProps<Props>();

const model = defineModel<T>();
</script>

<template>
    <SelectRoot v-model="model">
        <SelectTrigger
            :aria-label="label"
            class="inline-flex h-11 items-center gap-2 rounded-full border border-slate-200 bg-white pr-3 pl-4 text-sm font-semibold text-slate-900 transition-colors outline-none hover:border-slate-400 focus-visible:ring-2 focus-visible:ring-amber-400 data-[state=open]:border-slate-900"
        >
            <SelectValue />
            <SelectIcon>
                <ChevronDown class="size-4 text-slate-500" />
            </SelectIcon>
        </SelectTrigger>

        <SelectPortal>
            <SelectContent
                position="popper"
                :side-offset="8"
                :body-lock="false"
                class="z-[60] min-w-(--reka-select-trigger-width) overflow-hidden rounded-2xl bg-white p-1 shadow-xl ring-1 shadow-slate-900/10 ring-slate-900/5 data-[state=open]:animate-in data-[state=open]:fade-in-0 data-[state=open]:zoom-in-95"
            >
                <SelectViewport>
                    <SelectItem
                        v-for="option in options"
                        :key="option.value"
                        :value="option.value"
                        class="relative flex cursor-pointer items-center rounded-xl py-2 pr-9 pl-3 text-sm font-semibold text-slate-700 outline-none select-none data-highlighted:bg-slate-100 data-highlighted:text-slate-950 data-[state=checked]:text-slate-950"
                    >
                        <SelectItemText>{{ option.label }}</SelectItemText>
                        <SelectItemIndicator class="absolute right-3">
                            <Check class="size-4 text-amber-500" />
                        </SelectItemIndicator>
                    </SelectItem>
                </SelectViewport>
            </SelectContent>
        </SelectPortal>
    </SelectRoot>
</template>
