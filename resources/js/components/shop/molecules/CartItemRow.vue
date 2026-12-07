<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3';
import { Trash2 } from '@lucide/vue';
import { useDebounceFn } from '@vueuse/core';
import { computed, ref, watch } from 'vue';
import { toast } from 'vue-sonner';
import IconButton from '@/components/shop/atoms/IconButton.vue';
import ProductImage from '@/components/shop/atoms/ProductImage.vue';
import QuantityInput from '@/components/shop/atoms/QuantityInput.vue';
import { formatMoney } from '@/composables/useMoney';
import { useShopPreferences } from '@/composables/useShopPreferences';
import { productUrl } from '@/lib/shop';
import { destroy, update } from '@/routes/cart/items';
import type { ShopCartItem } from '@/types';

type Props = {
    item: ShopCartItem;
};

const props = defineProps<Props>();

const preferences = useShopPreferences();
const quantity = ref(props.item.quantity);
const isRemoving = ref(false);

const detailsUrl = computed(() => productUrl(props.item));
const currencyCode = computed(() => preferences.currency.value?.code ?? null);
const unitAmount = computed(() => {
    const price = preferences.priceOf(props.item.prices);

    if (!price) {
        return null;
    }

    return preferences.showNet.value ? price.net : price.gross;
});

watch(
    () => props.item.quantity,
    (saved) => (quantity.value = saved),
);

const saveQuantity = useDebounceFn((value: number) => {
    router.patch(
        update.url(props.item.id),
        { quantity: value },
        {
            preserveScroll: true,
            preserveState: true,
            onError: (errors) => {
                quantity.value = props.item.quantity;
                toast.error(
                    errors.quantity ?? 'The quantity could not be changed.',
                );
            },
        },
    );
}, 400);

watch(quantity, (value) => {
    if (value !== props.item.quantity && Number.isInteger(value)) {
        void saveQuantity(value);
    }
});

function remove(): void {
    router.delete(destroy.url(props.item.id), {
        preserveScroll: true,
        onStart: () => (isRemoving.value = true),
        onFinish: () => (isRemoving.value = false),
    });
}
</script>

<template>
    <article
        class="flex flex-wrap items-center gap-4 rounded-3xl bg-white p-4 ring-1 ring-slate-200 sm:flex-nowrap sm:gap-6"
        :class="{ 'opacity-50': isRemoving }"
    >
        <Link :href="detailsUrl" class="shrink-0" tabindex="-1">
            <ProductImage
                :src="item.imageUrl"
                :alt="item.name"
                class="size-24 rounded-2xl"
            />
        </Link>

        <div class="flex min-w-0 flex-1 flex-col gap-1">
            <h3 class="line-clamp-2 leading-snug font-bold">
                <Link
                    :href="detailsUrl"
                    class="text-slate-950 hover:text-amber-600"
                >
                    {{ item.name }}
                </Link>
            </h3>
            <p class="text-xs text-slate-500">SKU: {{ item.sku }}</p>
            <p
                v-if="unitAmount !== null && currencyCode"
                class="text-sm text-slate-600"
            >
                {{ formatMoney(unitAmount, currencyCode) }}
                <span v-if="preferences.showNet.value">net</span>
                / unit
            </p>
            <p v-else class="text-sm text-slate-500">
                {{
                    currencyCode
                        ? `Not available in ${currencyCode}`
                        : 'Price unavailable'
                }}
            </p>
        </div>

        <QuantityInput
            v-model="quantity"
            :max="Math.max(item.stock, 1)"
            :disabled="isRemoving"
        />

        <p
            class="w-28 text-right text-lg font-black tracking-tight text-slate-950"
        >
            <template v-if="unitAmount !== null && currencyCode">
                {{ formatMoney(unitAmount * item.quantity, currencyCode) }}
            </template>
        </p>

        <IconButton
            :label="`Remove ${item.name} from the cart`"
            :disabled="isRemoving"
            @click="remove"
        >
            <Trash2 class="size-5" />
        </IconButton>
    </article>
</template>
