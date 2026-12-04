<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { PartyPopper } from '@lucide/vue';
import ShopButton from '@/components/shop/atoms/ShopButton.vue';
import { home } from '@/routes';

type Props = {
    orderNumber: string;
};

defineProps<Props>();
</script>

<template>
    <Head title="Thank you for your order" />

    <div
        class="mx-auto flex w-[90%] max-w-3xl flex-col items-center gap-8 rounded-3xl bg-slate-50 px-6 py-16 text-center ring-1 ring-slate-200 sm:py-20"
    >
        <span
            class="flex size-20 items-center justify-center rounded-full bg-amber-400 text-slate-950"
        >
            <PartyPopper class="size-10" />
        </span>

        <div class="space-y-3">
            <p
                class="text-xs font-bold tracking-[0.2em] text-amber-600 uppercase"
            >
                Order placed
            </p>
            <h1
                class="text-4xl font-black tracking-tight text-slate-950 sm:text-5xl"
            >
                Thank you for your order
            </h1>
            <p class="text-slate-600">
                We will let you know as soon as it is on its way.
            </p>
        </div>

        <div class="rounded-2xl bg-white px-8 py-5 ring-1 ring-slate-200">
            <p class="text-sm text-slate-500">Order number</p>
            <p class="text-2xl font-black tracking-tight text-slate-950">
                {{ orderNumber }}
            </p>
        </div>

        <ShopButton :href="home.url()" size="lg">Back to the shop</ShopButton>
    </div>
</template>
