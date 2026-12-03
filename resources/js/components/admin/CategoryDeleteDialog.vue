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
import { destroy } from '@/routes/admin/categories';
import type { Category } from '@/types';

type Props = {
    open: boolean;
    category: Category | null;
};

const props = defineProps<Props>();
const emit = defineEmits<{
    'update:open': [value: boolean];
}>();

const processing = ref(false);

const confirmDelete = () => {
    if (!props.category) {
        return;
    }

    router.visit(destroy(props.category.id), {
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
                <DialogTitle>Delete category</DialogTitle>
                <DialogDescription>
                    Are you sure you want to delete
                    <strong>{{ props.category?.name }}</strong>? Its products
                    will be left without a category. This action cannot be
                    undone.
                </DialogDescription>
            </DialogHeader>

            <DialogFooter class="gap-2">
                <DialogClose as-child>
                    <Button variant="secondary"> Cancel </Button>
                </DialogClose>

                <Button
                    data-test="category-delete-confirm"
                    variant="destructive"
                    :disabled="processing"
                    @click="confirmDelete"
                >
                    Delete category
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
