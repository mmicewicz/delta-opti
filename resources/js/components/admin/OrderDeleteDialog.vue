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
import { destroy } from '@/routes/admin/orders';
import type { OrderListItem } from '@/types';

type Props = {
    open: boolean;
    order: OrderListItem | null;
};

const props = defineProps<Props>();
const emit = defineEmits<{
    'update:open': [value: boolean];
}>();

const processing = ref(false);

const confirmDelete = () => {
    if (!props.order) {
        return;
    }

    router.visit(destroy(props.order.id), {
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
                <DialogTitle>Delete order</DialogTitle>
                <DialogDescription>
                    Are you sure you want to delete order
                    <strong
                        >{{ props.order?.number }} by
                        {{ props.order?.firstName }}
                        {{ props.order?.lastName }}</strong
                    >? Its items will be removed with it. Stock is not changed.
                    This action cannot be undone.
                </DialogDescription>
            </DialogHeader>

            <DialogFooter class="gap-2">
                <DialogClose as-child>
                    <Button variant="secondary"> Cancel </Button>
                </DialogClose>

                <Button
                    data-test="order-delete-confirm"
                    variant="destructive"
                    :disabled="processing"
                    @click="confirmDelete"
                >
                    Delete order
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
