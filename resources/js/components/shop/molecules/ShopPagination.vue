<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ChevronLeft, ChevronRight } from '@lucide/vue';

type Props = {
    currentPage: number;
    lastPage: number;
    pageUrl: (page: number) => string;
};

defineProps<Props>();
</script>

<template>
    <nav
        v-if="lastPage > 1"
        aria-label="Pagination"
        class="flex items-center justify-center gap-2"
    >
        <Link
            v-if="currentPage > 1"
            :href="pageUrl(currentPage - 1)"
            class="flex size-11 items-center justify-center rounded-full text-slate-700 ring-1 ring-slate-200 transition-colors hover:bg-slate-900 hover:text-white"
            aria-label="Previous page"
        >
            <ChevronLeft class="size-5" />
        </Link>

        <Link
            v-for="page in lastPage"
            :key="page"
            :href="pageUrl(page)"
            class="flex size-11 items-center justify-center rounded-full text-sm font-bold transition-colors"
            :class="
                page === currentPage
                    ? 'bg-slate-900 text-white'
                    : 'text-slate-700 ring-1 ring-slate-200 hover:bg-slate-100'
            "
            :aria-current="page === currentPage ? 'page' : undefined"
        >
            {{ page }}
        </Link>

        <Link
            v-if="currentPage < lastPage"
            :href="pageUrl(currentPage + 1)"
            class="flex size-11 items-center justify-center rounded-full text-slate-700 ring-1 ring-slate-200 transition-colors hover:bg-slate-900 hover:text-white"
            aria-label="Next page"
        >
            <ChevronRight class="size-5" />
        </Link>
    </nav>
</template>
