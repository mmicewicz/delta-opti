<script setup lang="ts">
import { ChevronLeft, ChevronRight } from '@lucide/vue';
import { useSwipe } from '@vueuse/core';
import { computed, ref, useTemplateRef } from 'vue';
import IconButton from '@/components/shop/atoms/IconButton.vue';
import ProductImage from '@/components/shop/atoms/ProductImage.vue';

type Props = {
    imageUrls: string[];
    alt: string;
};

const props = defineProps<Props>();

const viewport = useTemplateRef<HTMLElement>('viewport');
const activeIndex = ref(0);
const imageCount = computed(() => props.imageUrls.length);

function goTo(index: number): void {
    activeIndex.value = (index + imageCount.value) % imageCount.value;
}

const next = (): void => goTo(activeIndex.value + 1);
const previous = (): void => goTo(activeIndex.value - 1);

useSwipe(viewport, {
    onSwipeEnd: (_event, direction) => {
        if (imageCount.value < 2) {
            return;
        }

        if (direction === 'left') {
            next();
        } else if (direction === 'right') {
            previous();
        }
    },
});
</script>

<template>
    <div class="flex flex-col gap-4">
        <ProductImage
            v-if="imageCount === 0"
            :src="null"
            :alt="alt"
            class="aspect-square rounded-[2rem]"
        />

        <section
            v-else
            ref="viewport"
            class="relative overflow-hidden rounded-[2rem] bg-slate-100"
            aria-roledescription="carousel"
            :aria-label="`${alt} photos`"
            @keydown.left.prevent="previous"
            @keydown.right.prevent="next"
        >
            <div
                class="flex transition-transform duration-500 ease-out motion-reduce:transition-none"
                :style="{ transform: `translateX(-${activeIndex * 100}%)` }"
            >
                <ProductImage
                    v-for="(url, index) in imageUrls"
                    :key="url"
                    :src="url"
                    :alt="`${alt}, photo ${index + 1} of ${imageCount}`"
                    class="aspect-square w-full shrink-0"
                    aria-roledescription="slide"
                    :aria-hidden="index !== activeIndex"
                />
            </div>

            <template v-if="imageCount > 1">
                <IconButton
                    label="Previous photo"
                    class="absolute top-1/2 left-4 -translate-y-1/2 bg-white/80 shadow-sm backdrop-blur hover:bg-white"
                    @click="previous"
                >
                    <ChevronLeft class="size-5" />
                </IconButton>
                <IconButton
                    label="Next photo"
                    class="absolute top-1/2 right-4 -translate-y-1/2 bg-white/80 shadow-sm backdrop-blur hover:bg-white"
                    @click="next"
                >
                    <ChevronRight class="size-5" />
                </IconButton>
                <span
                    class="absolute right-4 bottom-4 rounded-full bg-slate-950/60 px-3 py-1 text-xs font-semibold text-white"
                    aria-live="polite"
                >
                    {{ activeIndex + 1 }} / {{ imageCount }}
                </span>
            </template>
        </section>

        <div
            v-if="imageCount > 1"
            class="-m-1 flex gap-3 overflow-x-auto p-1"
            role="group"
            aria-label="Choose a photo"
        >
            <button
                v-for="(url, index) in imageUrls"
                :key="url"
                type="button"
                class="size-20 shrink-0 overflow-hidden rounded-2xl ring-2 transition focus-visible:ring-amber-400 focus-visible:outline-none"
                :class="
                    index === activeIndex
                        ? 'ring-amber-400'
                        : 'opacity-70 ring-transparent hover:opacity-100'
                "
                :aria-label="`Show photo ${index + 1}`"
                :aria-current="index === activeIndex"
                @click="goTo(index)"
            >
                <img
                    :src="url"
                    alt=""
                    loading="lazy"
                    class="size-full object-cover"
                />
            </button>
        </div>
    </div>
</template>
