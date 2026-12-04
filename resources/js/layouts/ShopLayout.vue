<script setup lang="ts">
import { Toaster } from 'vue-sonner';
import ShopFooter from '@/components/shop/organisms/ShopFooter.vue';
import ShopHeader from '@/components/shop/organisms/ShopHeader.vue';
</script>

<template>
    <div class="flex min-h-screen flex-col bg-white text-slate-900">
        <ShopHeader />
        <main class="flex-1 pt-28 pb-16">
            <slot />
        </main>
        <ShopFooter />
        <Toaster position="bottom-right" rich-colors />
    </div>
</template>
