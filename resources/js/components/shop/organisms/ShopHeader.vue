<script setup lang="ts">
import { Menu, Search, X } from '@lucide/vue';
import { ref } from 'vue';
import IconButton from '@/components/shop/atoms/IconButton.vue';
import ShopLogo from '@/components/shop/atoms/ShopLogo.vue';
import CartIndicator from '@/components/shop/molecules/CartIndicator.vue';
import CategoryNav from '@/components/shop/molecules/CategoryNav.vue';
import CurrencySwitcher from '@/components/shop/molecules/CurrencySwitcher.vue';
import ProductSearchForm from '@/components/shop/molecules/ProductSearchForm.vue';
import PurchaseTypeSwitch from '@/components/shop/molecules/PurchaseTypeSwitch.vue';
import { useShop } from '@/composables/useShop';

type Panel = 'menu' | 'search';

const shop = useShop();
const openPanel = ref<Panel | null>(null);

function toggle(panel: Panel): void {
    openPanel.value = openPanel.value === panel ? null : panel;
}

function close(): void {
    openPanel.value = null;
}
</script>

<template>
    <header class="fixed inset-x-4 top-4 z-50">
        <div
            class="mx-auto max-w-7xl rounded-3xl shadow-lg ring-1 shadow-slate-900/5 ring-slate-900/5 backdrop-blur-xl transition-colors"
            :class="openPanel ? 'bg-white' : 'bg-white/85'"
        >
            <div class="flex h-16 items-center gap-2 px-4 sm:gap-3 sm:px-6">
                <ShopLogo />

                <CategoryNav
                    :categories="shop.categories"
                    class="hidden min-w-0 flex-1 justify-center overflow-x-auto lg:flex"
                />

                <div class="ml-auto flex items-center gap-2 sm:gap-3 lg:ml-0">
                    <div class="hidden md:block">
                        <PurchaseTypeSwitch />
                    </div>
                    <div class="hidden sm:block">
                        <CurrencySwitcher />
                    </div>
                    <IconButton
                        :label="
                            openPanel === 'search'
                                ? 'Close search'
                                : 'Search products'
                        "
                        :aria-expanded="openPanel === 'search'"
                        aria-controls="shop-search"
                        @click="toggle('search')"
                    >
                        <X v-if="openPanel === 'search'" class="size-5" />
                        <Search v-else class="size-5" />
                    </IconButton>
                    <CartIndicator :count="shop.cartItemsCount" />
                    <IconButton
                        :label="
                            openPanel === 'menu' ? 'Close menu' : 'Open menu'
                        "
                        class="lg:hidden"
                        :aria-expanded="openPanel === 'menu'"
                        aria-controls="shop-mobile-menu"
                        @click="toggle('menu')"
                    >
                        <X v-if="openPanel === 'menu'" class="size-5" />
                        <Menu v-else class="size-5" />
                    </IconButton>
                </div>
            </div>

            <div
                v-if="openPanel === 'search'"
                id="shop-search"
                class="border-t border-slate-200/70 px-4 py-4 sm:px-6"
            >
                <ProductSearchForm
                    autofocus
                    class="mx-auto max-w-xl"
                    @submitted="close"
                />
            </div>

            <div
                v-show="openPanel === 'menu'"
                id="shop-mobile-menu"
                class="max-h-[calc(100dvh-7rem)] overflow-y-auto border-t border-slate-200/70 px-4 py-4 lg:hidden"
            >
                <CategoryNav
                    :categories="shop.categories"
                    orientation="vertical"
                    @navigate="close"
                />
                <div
                    class="mt-4 space-y-3 border-t border-slate-200/70 pt-4 md:hidden"
                >
                    <p
                        class="px-4 text-xs font-bold tracking-[0.2em] text-slate-400 uppercase"
                    >
                        Prices
                    </p>
                    <div
                        class="flex flex-wrap items-center justify-between gap-4 px-4"
                    >
                        <PurchaseTypeSwitch />
                        <div class="sm:hidden">
                            <CurrencySwitcher />
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </header>
</template>
