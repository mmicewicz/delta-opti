<script setup lang="ts">
import { ShoppingCart } from '@lucide/vue';
import { router } from '@inertiajs/vue3';
import { ref } from 'vue';
import { toast } from 'vue-sonner';
import ShopButton from '@/components/shop/atoms/ShopButton.vue';
import { store } from '@/routes/cart/items';

type Props = {
    productId: number;
    quantity?: number;
    disabled?: boolean;
    variant?: 'primary' | 'accent';
    size?: 'sm' | 'md' | 'lg';
};

const props = withDefaults(defineProps<Props>(), {
    quantity: 1,
    disabled: false,
    variant: 'primary',
    size: 'md',
});

const isAdding = ref(false);

function addToCart(): void {
    router.post(
        store.url(),
        { product_id: props.productId, quantity: props.quantity },
        {
            preserveScroll: true,
            onStart: () => (isAdding.value = true),
            onFinish: () => (isAdding.value = false),
            onError: (errors) => {
                toast.error(
                    errors.product_id ??
                        errors.quantity ??
                        'The product could not be added to the cart.',
                );
            },
        },
    );
}
</script>

<template>
    <ShopButton
        :variant="variant"
        :size="size"
        :disabled="disabled || isAdding"
        @click="addToCart"
    >
        <ShoppingCart class="size-4" />
        {{ isAdding ? 'Adding…' : 'Add to cart' }}
    </ShopButton>
</template>
