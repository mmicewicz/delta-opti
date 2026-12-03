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
import { destroy } from '@/routes/admin/carriers';
import type { Carrier } from '@/types';

type Props = {
    open: boolean;
    carrier: Carrier | null;
};

const props = defineProps<Props>();
const emit = defineEmits<{
    'update:open': [value: boolean];
}>();

const processing = ref(false);

const confirmDelete = () => {
    if (!props.carrier) {
        return;
    }

    router.visit(destroy(props.carrier.id), {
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
                <DialogTitle>Delete carrier</DialogTitle>
                <DialogDescription>
                    Are you sure you want to delete
                    <strong>{{ props.carrier?.name }}</strong>? This action
                    cannot be undone.
                </DialogDescription>
            </DialogHeader>

            <DialogFooter class="gap-2">
                <DialogClose as-child>
                    <Button variant="secondary"> Cancel </Button>
                </DialogClose>

                <Button
                    data-test="carrier-delete-confirm"
                    variant="destructive"
                    :disabled="processing"
                    @click="confirmDelete"
                >
                    Delete carrier
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
