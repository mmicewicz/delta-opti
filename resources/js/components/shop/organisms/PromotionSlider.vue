<script setup lang="ts">
import { ArrowRight, ChevronLeft, ChevronRight } from '@lucide/vue';
import {
    useElementHover,
    useFocusWithin,
    useIntervalFn,
    usePreferredReducedMotion,
    useSwipe,
} from '@vueuse/core';
import { computed, ref, useTemplateRef, watchEffect } from 'vue';
import IconButton from '@/components/shop/atoms/IconButton.vue';
import PriceTag from '@/components/shop/atoms/PriceTag.vue';
import ProductImage from '@/components/shop/atoms/ProductImage.vue';
import ShopBadge from '@/components/shop/atoms/ShopBadge.vue';
import ShopButton from '@/components/shop/atoms/ShopButton.vue';
import { useShopPreferences } from '@/composables/useShopPreferences';
import { productUrl } from '@/lib/shop';
import type { ShopProduct } from '@/types';

type Props = {
    products: ShopProduct[];
    interval?: number;
};

const props = withDefaults(defineProps<Props>(), {
    interval: 6000,
});

const preferences = useShopPreferences();
const slider = useTemplateRef<HTMLElement>('slider');
const activeIndex = ref(0);
const slideCount = computed(() => props.products.length);

function goTo(index: number): void {
    activeIndex.value = (index + slideCount.value) % slideCount.value;
}

const next = (): void => goTo(activeIndex.value + 1);
const previous = (): void => goTo(activeIndex.value - 1);

const isHovered = useElementHover(slider);
const { focused: hasFocus } = useFocusWithin(slider);
const reducedMotion = usePreferredReducedMotion();

const { pause, resume } = useIntervalFn(next, () => props.interval, {
    immediate: false,
});

watchEffect(() => {
    const shouldPlay =
        slideCount.value > 1 &&
        !isHovered.value &&
        !hasFocus.value &&
        reducedMotion.value !== 'reduce';

    if (shouldPlay) {
        resume();
    } else {
        pause();
    }
});

useSwipe(slider, {
    onSwipeEnd: (_event, direction) => {
        if (direction === 'left') {
            next();
        } else if (direction === 'right') {
            previous();
        }
    },
});
</script>

<template>
    <section
        v-if="products.length"
        ref="slider"
        class="relative mx-auto w-[90%] overflow-hidden rounded-[2rem] bg-linear-to-br from-[#0d1b3d] via-[#162038] to-[#26292f] text-white shadow-2xl shadow-slate-900/20"
        aria-roledescription="carousel"
        aria-label="Featured products"
    >
        <div
            class="flex transition-transform duration-700 ease-out motion-reduce:transition-none"
            :style="{ transform: `translateX(-${activeIndex * 100}%)` }"
        >
            <article
                v-for="(product, index) in products"
                :key="product.id"
                class="grid w-full shrink-0 items-center gap-8 px-8 pt-10 pb-24 sm:px-14 lg:min-h-[34rem] lg:grid-cols-2 lg:gap-12 lg:px-20 lg:py-16"
                aria-roledescription="slide"
                :aria-label="`${index + 1} of ${products.length}`"
                :aria-hidden="index !== activeIndex"
                :inert="index !== activeIndex"
            >
                <div class="order-2 flex flex-col items-start gap-6 lg:order-1">
                    <ShopBadge v-if="product.isPromotion">Promotion</ShopBadge>
                    <h2
                        class="text-4xl leading-[1.05] font-black tracking-tight sm:text-5xl xl:text-6xl"
                    >
                        {{ product.name }}
                    </h2>
                    <p
                        v-if="product.shortDescription"
                        class="max-w-lg text-base font-semibold text-white/70 sm:text-lg"
                    >
                        {{ product.shortDescription }}
                    </p>
                    <PriceTag
                        :price="preferences.priceOf(product.prices)"
                        :currency-code="
                            preferences.currency.value?.code ?? null
                        "
                        :show-net="preferences.showNet.value"
                        size="xl"
                        tone="light"
                    />
                    <ShopButton
                        :href="productUrl(product)"
                        variant="accent"
                        size="lg"
                    >
                        View product
                        <ArrowRight class="size-5" />
                    </ShopButton>
                </div>

                <ProductImage
                    :src="product.imageUrl"
                    :alt="product.name"
                    tone="dark"
                    class="order-1 aspect-4/3 rounded-3xl ring-1 ring-white/10 lg:order-2"
                />
            </article>
        </div>

        <div
            v-if="products.length > 1"
            class="absolute inset-x-0 bottom-6 flex items-center justify-between px-8 sm:px-14 lg:px-20"
        >
            <div class="flex gap-2">
                <button
                    v-for="(product, index) in products"
                    :key="product.id"
                    type="button"
                    class="h-2 rounded-full transition-all"
                    :class="
                        index === activeIndex
                            ? 'w-8 bg-amber-400'
                            : 'w-2 bg-white/30 hover:bg-white/60'
                    "
                    :aria-label="`Show slide ${index + 1}`"
                    :aria-current="index === activeIndex"
                    @click="goTo(index)"
                />
            </div>
            <div class="flex gap-2">
                <IconButton
                    label="Previous slide"
                    variant="glass"
                    @click="previous"
                >
                    <ChevronLeft class="size-5" />
                </IconButton>
                <IconButton label="Next slide" variant="glass" @click="next">
                    <ChevronRight class="size-5" />
                </IconButton>
            </div>
        </div>
    </section>
</template>
