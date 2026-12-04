<script setup lang="ts">
import ShopLogo from '@/components/shop/atoms/ShopLogo.vue';
import CategoryNav from '@/components/shop/molecules/CategoryNav.vue';
import { useShop } from '@/composables/useShop';

const shop = useShop();
const year = new Date().getFullYear();
</script>

<template>
    <footer class="mx-4 mb-4 rounded-[2rem] bg-slate-950 text-white">
        <div
            class="mx-auto grid max-w-7xl gap-10 px-6 py-12 sm:px-10 md:grid-cols-3"
        >
            <div class="space-y-3">
                <ShopLogo tone="light" />
                <p class="max-w-xs text-sm text-white/60">
                    Products straight from our stock, with clear prices and fast
                    shipping.
                </p>
            </div>

            <div>
                <h2
                    class="mb-3 text-xs font-bold tracking-[0.2em] text-white/40 uppercase"
                >
                    Categories
                </h2>
                <CategoryNav
                    :categories="shop.categories"
                    orientation="vertical"
                    class="-ml-4 [&_a]:text-white/70 [&_a:hover]:bg-white/10 [&_a:hover]:text-white"
                />
            </div>

            <div>
                <h2
                    class="mb-3 text-xs font-bold tracking-[0.2em] text-white/40 uppercase"
                >
                    Contact
                </h2>
                <ul class="space-y-2 text-sm text-white/70">
                    <li>Monday – Friday, 8:00 – 16:00</li>
                    <li>
                        <a
                            href="mailto:shop@deltaopti.example"
                            class="hover:text-white"
                        >
                            shop@deltaopti.example
                        </a>
                    </li>
                </ul>
            </div>
        </div>
        <div
            class="border-t border-white/10 px-6 py-5 text-center text-xs text-white/40"
        >
            © {{ year }} DeltaOpti. All rights reserved.
        </div>
    </footer>
</template>
