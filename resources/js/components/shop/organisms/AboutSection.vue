<script setup lang="ts">
import { FileText, ShieldCheck, Truck } from '@lucide/vue';
import SectionHeading from '@/components/shop/molecules/SectionHeading.vue';

const features = [
    {
        icon: Truck,
        title: 'Shipped from our own stock',
        text: 'Every product you see is waiting in one of our warehouses, so your order leaves as soon as it is placed.',
    },
    {
        icon: FileText,
        title: 'Clear prices with VAT',
        text: 'Each price shows the net amount and the VAT rate, and every order comes with a proper VAT invoice.',
    },
    {
        icon: ShieldCheck,
        title: 'Safe and simple shopping',
        text: 'No account needed: add products to the cart, choose your currency and order in a few steps.',
    },
];
</script>

<template>
    <section class="rounded-[2rem] bg-slate-100 px-6 py-14 sm:px-12 lg:px-16">
        <SectionHeading
            eyebrow="Why DeltaOpti"
            title="A shop that keeps it simple"
            description="DeltaOpti sells straight from stock. We keep the range focused, the prices transparent and the way to your order short."
        />
        <ul class="mt-10 grid gap-6 md:grid-cols-3">
            <li
                v-for="feature in features"
                :key="feature.title"
                class="rounded-3xl bg-white p-6 ring-1 ring-slate-200"
            >
                <span
                    class="inline-flex size-12 items-center justify-center rounded-2xl bg-slate-900 text-amber-400"
                >
                    <component :is="feature.icon" class="size-6" />
                </span>
                <h3 class="mt-5 text-lg font-bold text-slate-950">
                    {{ feature.title }}
                </h3>
                <p class="mt-2 text-sm leading-relaxed text-slate-600">
                    {{ feature.text }}
                </p>
            </li>
        </ul>
    </section>
</template>
