<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { home } from '@/routes';

type Props = {
    tone?: 'dark' | 'light';
};

withDefaults(defineProps<Props>(), {
    tone: 'dark',
});
</script>

<template>
    <Link
        :href="home()"
        class="text-xl font-black tracking-tight"
        :class="tone === 'dark' ? 'text-slate-950' : 'text-white'"
    >
        Delta<span class="text-amber-500">Opti</span>
    </Link>
</template>
