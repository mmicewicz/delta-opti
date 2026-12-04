<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import { home } from '@/routes';
import type { ShopCategory } from '@/types';

type Props = {
    categories: ShopCategory[];
    orientation?: 'horizontal' | 'vertical';
};

withDefaults(defineProps<Props>(), {
    orientation: 'horizontal',
});

const emit = defineEmits<{ navigate: [] }>();

const page = usePage();

const activeSlug = computed(() =>
    new URL(page.url, 'http://shop').searchParams.get('category'),
);

function categoryHref(slug: string): string {
    return `${home.url({ query: { category: slug } })}#products`;
}
</script>

<template>
    <nav aria-label="Categories">
        <ul
            class="flex gap-1"
            :class="orientation === 'horizontal' ? 'items-center' : 'flex-col'"
        >
            <li v-for="category in categories" :key="category.id">
                <Link
                    :href="categoryHref(category.slug)"
                    class="block rounded-full px-4 py-2 text-sm font-semibold transition-colors"
                    :class="
                        activeSlug === category.slug
                            ? 'bg-slate-900 text-white'
                            : 'text-slate-600 hover:bg-slate-100 hover:text-slate-950'
                    "
                    :aria-current="
                        activeSlug === category.slug ? 'page' : undefined
                    "
                    @click="emit('navigate')"
                >
                    {{ category.name }}
                </Link>
            </li>
        </ul>
    </nav>
</template>
