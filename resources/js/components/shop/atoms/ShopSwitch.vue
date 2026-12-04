<script setup lang="ts">
import { SwitchRoot, SwitchThumb } from 'reka-ui';

type Props = {
    label: string;
};

defineProps<Props>();

const model = defineModel<boolean>({ default: false });
</script>

<template>
    <SwitchRoot
        v-model="model"
        :aria-label="label"
        class="relative inline-flex h-7 w-12 shrink-0 cursor-pointer items-center rounded-full p-0.5 transition-colors outline-none focus-visible:ring-2 focus-visible:ring-amber-400 focus-visible:ring-offset-2 data-[state=checked]:bg-slate-900 data-[state=unchecked]:bg-slate-300"
    >
        <SwitchThumb
            class="block size-6 rounded-full bg-white shadow transition-transform data-[state=checked]:translate-x-5 data-[state=checked]:bg-amber-400"
        />
    </SwitchRoot>
</template>
