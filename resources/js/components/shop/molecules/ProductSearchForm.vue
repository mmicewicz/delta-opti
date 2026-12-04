<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { Search } from '@lucide/vue';
import { onMounted, ref, useTemplateRef } from 'vue';
import { search as searchRoute } from '@/routes';

type Props = {
    initialSearch?: string;
    autofocus?: boolean;
};

const props = withDefaults(defineProps<Props>(), {
    initialSearch: '',
    autofocus: false,
});

const emit = defineEmits<{ submitted: [] }>();

const search = ref(props.initialSearch);
const input = useTemplateRef<HTMLInputElement>('input');

onMounted(() => {
    if (props.autofocus) {
        input.value?.focus();
    }
});

function submit(): void {
    const phrase = search.value.trim();

    if (phrase === '') {
        input.value?.focus();

        return;
    }

    router.get(searchRoute.url({ query: { q: phrase } }));
    emit('submitted');
}
</script>

<template>
    <form role="search" class="relative" @submit.prevent="submit">
        <label for="product-search" class="sr-only">
            Search products by name or SKU
        </label>
        <input
            id="product-search"
            ref="input"
            v-model="search"
            type="search"
            maxlength="100"
            autocomplete="off"
            placeholder="Search by name or SKU"
            class="h-12 w-full rounded-full border border-slate-200 bg-white pr-14 pl-5 text-base text-slate-950 transition-colors outline-none placeholder:text-slate-400 focus:border-slate-400 focus:ring-2 focus:ring-amber-400"
        />
        <button
            type="submit"
            aria-label="Search"
            class="absolute top-1 right-1 inline-flex size-10 items-center justify-center rounded-full bg-slate-900 text-white transition-colors hover:bg-slate-700 focus-visible:ring-2 focus-visible:ring-amber-400 focus-visible:outline-none"
        >
            <Search class="size-4" />
        </button>
    </form>
</template>
