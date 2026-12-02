<script setup lang="ts">
import { Form } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import InputError from '@/components/InputError.vue';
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
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { store, update } from '@/routes/admin/taxes';
import type { Tax } from '@/types';

type Props = {
    open: boolean;
    tax: Tax | null;
};

const props = defineProps<Props>();
const emit = defineEmits<{
    'update:open': [value: boolean];
}>();

const formKey = ref(0);

const isEditing = computed(() => props.tax !== null);

const handleOpenChange = (nextOpen: boolean) => {
    emit('update:open', nextOpen);
};

watch(
    () => props.open,
    (open) => {
        if (open) {
            formKey.value++;
        }
    },
);
</script>

<template>
    <Dialog :open="props.open" @update:open="handleOpenChange">
        <DialogContent>
            <Form
                :key="formKey"
                v-bind="isEditing ? update.form(props.tax!.id) : store.form()"
                class="space-y-6"
                v-slot="{ errors, processing }"
                @success="handleOpenChange(false)"
            >
                <DialogHeader>
                    <DialogTitle>
                        {{ isEditing ? 'Edit tax' : 'Add tax' }}
                    </DialogTitle>
                    <DialogDescription>
                        {{
                            isEditing
                                ? 'Update the VAT rate details.'
                                : 'Add a new VAT rate to the application.'
                        }}
                    </DialogDescription>
                </DialogHeader>

                <div class="grid gap-2">
                    <Label for="name">Name</Label>
                    <Input
                        id="name"
                        name="name"
                        data-test="tax-name-input"
                        placeholder="23%"
                        :default-value="props.tax?.name"
                        required
                    />
                    <InputError :message="errors.name" />
                </div>

                <div class="grid gap-2">
                    <Label for="rate">Rate (%)</Label>
                    <Input
                        id="rate"
                        name="rate"
                        type="number"
                        min="0"
                        max="100"
                        data-test="tax-rate-input"
                        placeholder="23"
                        :default-value="props.tax?.rate"
                        required
                    />
                    <InputError :message="errors.rate" />
                </div>

                <DialogFooter class="gap-2">
                    <DialogClose as-child>
                        <Button variant="secondary"> Cancel </Button>
                    </DialogClose>

                    <Button
                        type="submit"
                        data-test="tax-submit"
                        :disabled="processing"
                    >
                        {{ isEditing ? 'Save' : 'Add tax' }}
                    </Button>
                </DialogFooter>
            </Form>
        </DialogContent>
    </Dialog>
</template>
