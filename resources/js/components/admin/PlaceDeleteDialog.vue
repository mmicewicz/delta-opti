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
import { destroy } from '@/routes/admin/places';
import type { Place } from '@/types';

type Props = {
    open: boolean;
    place: Place | null;
};

const props = defineProps<Props>();
const emit = defineEmits<{
    'update:open': [value: boolean];
}>();

const processing = ref(false);

const confirmDelete = () => {
    if (!props.place) {
        return;
    }

    router.visit(destroy(props.place.id), {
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
                <DialogTitle>Delete place</DialogTitle>
                <DialogDescription>
                    Are you sure you want to delete
                    <strong>{{ props.place?.name }}</strong>? This action cannot
                    be undone.
                </DialogDescription>
            </DialogHeader>

            <DialogFooter class="gap-2">
                <DialogClose as-child>
                    <Button variant="secondary"> Cancel </Button>
                </DialogClose>

                <Button
                    data-test="place-delete-confirm"
                    variant="destructive"
                    :disabled="processing"
                    @click="confirmDelete"
                >
                    Delete place
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
