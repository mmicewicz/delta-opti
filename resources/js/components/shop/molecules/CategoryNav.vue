<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { useCurrentUrl } from '@/composables/useCurrentUrl';
import { show } from '@/routes/categories';
import type { ShopCategory } from '@/types';

type Props = {
    categories: ShopCategory[];
    orientation?: 'horizontal' | 'vertical';
};

withDefaults(defineProps<Props>(), {
    orientation: 'horizontal',
});

const emit = defineEmits<{ navigate: [] }>();

const { isCurrentOrParentUrl } = useCurrentUrl();
</script>

<template>
    <nav aria-label="Categories">
        <ul
            class="flex gap-1"
            :class="orientation === 'horizontal' ? 'items-center' : 'flex-col'"
        >
            <li v-for="category in categories" :key="category.id">
                <Link
                    :href="show(category.slug)"
                    class="block rounded-full font-semibold whitespace-nowrap transition-colors"
                    :class="[
                        orientation === 'vertical'
                            ? 'px-4 py-3 text-base'
                            : 'px-4 py-2 text-sm',
                        isCurrentOrParentUrl(show(category.slug))
                            ? 'bg-slate-900 text-white'
                            : 'text-slate-600 hover:bg-slate-100 hover:text-slate-950',
                    ]"
                    :aria-current="
                        isCurrentOrParentUrl(show(category.slug))
                            ? 'page'
                            : undefined
                    "
                    @click="emit('navigate')"
                >
                    {{ category.name }}
                </Link>
            </li>
        </ul>
    </nav>
</template>
