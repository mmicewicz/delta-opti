<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { ref } from 'vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { destroy } from '@/routes/admin/products';
import type { Product } from '@/types';

type Props = {
    open: boolean;
    product: Product | null;
};

const props = defineProps<Props>();
const emit = defineEmits<{
    'update:open': [value: boolean];
}>();

const processing = ref(false);

const confirmDelete = () => {
    if (!props.product) {
        return;
    }

    router.visit(destroy(props.product.id), {
        preserveScroll: true,
        onStart: () => (processing.value = true),
        onFinish: () => (processing.value = false),
        onSuccess: () => emit('update:open', false),
    });
};
</script>

<template>
    <Dialog :open="props.open" @update:open="emit('update:open', $event)">
        <DialogContent>
            <DialogHeader>
                <DialogTitle>Delete product</DialogTitle>
                <DialogDescription>
                    Are you sure you want to delete
                    <strong>{{ props.product?.name }}</strong>? Its images and
                    whole price history will be removed. This action cannot be
                    undone.
                </DialogDescription>
            </DialogHeader>

            <DialogFooter class="gap-2">
                <DialogClose as-child>
                    <Button variant="secondary"> Cancel </Button>
                </DialogClose>

                <Button
                    data-test="product-delete-confirm"
                    variant="destructive"
                    :disabled="processing"
                    @click="confirmDelete"
                >
                    Delete product
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
