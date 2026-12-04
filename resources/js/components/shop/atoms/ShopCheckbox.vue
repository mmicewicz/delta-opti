<script setup lang="ts">
type Props = {
    id: string;
    label: string;
};

defineProps<Props>();

const model = defineModel<boolean>({ default: false });
</script>

<template>
    <label
        :for="id"
        class="inline-flex cursor-pointer items-center gap-3 text-sm font-semibold text-slate-800"
    >
        <input
            :id="id"
            v-model="model"
            type="checkbox"
            class="size-5 cursor-pointer rounded-md accent-slate-900 focus-visible:ring-2 focus-visible:ring-amber-400 focus-visible:outline-none"
        />
        {{ label }}
    </label>
</template>
