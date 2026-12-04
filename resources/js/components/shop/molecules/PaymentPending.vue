<script setup lang="ts">
import { LoaderCircle } from '@lucide/vue';

type Props = {
    paymentMethod?: string;
};

defineProps<Props>();
</script>

<template>
    <Teleport to="body">
        <div
            class="fixed inset-0 z-[70] flex items-center justify-center bg-slate-950/60 p-6 backdrop-blur-sm"
            role="alertdialog"
            aria-modal="true"
            aria-labelledby="payment-pending-title"
            aria-describedby="payment-pending-description"
        >
            <div
                class="flex w-full max-w-sm flex-col items-center gap-5 rounded-3xl bg-white px-8 py-10 text-center shadow-2xl"
            >
                <LoaderCircle
                    class="size-12 animate-spin text-amber-500"
                    aria-hidden="true"
                />
                <div class="space-y-2">
                    <h2
                        id="payment-pending-title"
                        class="text-xl font-black tracking-tight text-slate-950"
                    >
                        Waiting for the payment
                    </h2>
                    <p
                        id="payment-pending-description"
                        class="text-sm text-slate-600"
                        aria-live="polite"
                    >
                        <template v-if="paymentMethod">
                            Confirming your payment with {{ paymentMethod }}.
                        </template>
                        <template v-else>Confirming your payment.</template>
                        Please do not close this page.
                    </p>
                </div>
            </div>
        </div>
    </Teleport>
</template>
