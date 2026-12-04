<script setup lang="ts">
import { Menu, X } from '@lucide/vue';
import { ref } from 'vue';
import IconButton from '@/components/shop/atoms/IconButton.vue';
import ShopLogo from '@/components/shop/atoms/ShopLogo.vue';
import CartIndicator from '@/components/shop/molecules/CartIndicator.vue';
import CategoryNav from '@/components/shop/molecules/CategoryNav.vue';
import CurrencySwitcher from '@/components/shop/molecules/CurrencySwitcher.vue';
import PurchaseTypeSwitch from '@/components/shop/molecules/PurchaseTypeSwitch.vue';
import { useShop } from '@/composables/useShop';

const shop = useShop();
const isMenuOpen = ref(false);
</script>

<template>
    <header class="fixed inset-x-4 top-4 z-50">
        <div
            class="mx-auto max-w-7xl rounded-3xl bg-white/85 shadow-lg ring-1 shadow-slate-900/5 ring-slate-900/5 backdrop-blur-xl"
        >
            <div class="flex h-16 items-center gap-4 px-4 sm:px-6">
                <ShopLogo />

                <CategoryNav
                    :categories="shop.categories"
                    class="hidden min-w-0 flex-1 justify-center overflow-x-auto lg:flex"
                />

                <div class="ml-auto flex items-center gap-3 lg:ml-0">
                    <PurchaseTypeSwitch
                        :purchase-type="shop.purchaseType"
                        class="hidden md:inline-flex"
                    />
                    <CurrencySwitcher
                        :currencies="shop.currencies"
                        :currency="shop.currency"
                        class="hidden sm:inline-flex"
                    />
                    <CartIndicator :count="shop.cartItemsCount" />
                    <IconButton
                        :label="isMenuOpen ? 'Close menu' : 'Open menu'"
                        class="lg:hidden"
                        :aria-expanded="isMenuOpen"
                        aria-controls="shop-mobile-menu"
                        @click="isMenuOpen = !isMenuOpen"
                    >
                        <X v-if="isMenuOpen" class="size-5" />
                        <Menu v-else class="size-5" />
                    </IconButton>
                </div>
            </div>

            <div
                v-show="isMenuOpen"
                id="shop-mobile-menu"
                class="border-t border-slate-200/70 px-4 py-4 lg:hidden"
            >
                <CategoryNav
                    :categories="shop.categories"
                    orientation="vertical"
                    @navigate="isMenuOpen = false"
                />
                <div class="mt-4 flex flex-wrap items-center gap-4 md:hidden">
                    <CurrencySwitcher
                        :currencies="shop.currencies"
                        :currency="shop.currency"
                        class="sm:hidden"
                    />
                    <PurchaseTypeSwitch :purchase-type="shop.purchaseType" />
                </div>
            </div>
        </div>
    </header>
</template>
