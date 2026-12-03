<script setup lang="ts">
import { Form } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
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
import { store, update } from '@/routes/admin/payment-methods';
import type { PaymentMethod } from '@/types';

type Props = {
    open: boolean;
    paymentMethod: PaymentMethod | null;
};

const props = defineProps<Props>();
const emit = defineEmits<{
    'update:open': [value: boolean];
}>();

const logoUrlPlaceholder = 'https://example.com/logo.svg';

const formKey = ref(0);

const isEditing = computed(() => props.paymentMethod !== null);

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
                v-bind="
                    isEditing
                        ? update.form(props.paymentMethod!.id)
                        : store.form()
                "
                class="space-y-6"
                v-slot="{ errors, processing }"
                @success="handleOpenChange(false)"
            >
                <DialogHeader>
                    <DialogTitle>
                        {{
                            isEditing
                                ? 'Edit payment method'
                                : 'Add payment method'
                        }}
                    </DialogTitle>
                    <DialogDescription>
                        {{
                            isEditing
                                ? 'Update the payment method details.'
                                : 'Add a new payment method to the application.'
                        }}
                    </DialogDescription>
                </DialogHeader>

                <div class="grid gap-2">
                    <Label for="name">Name</Label>
                    <Input
                        id="name"
                        name="name"
                        data-test="payment-method-name-input"
                        placeholder="Przelewy24"
                        :default-value="props.paymentMethod?.name"
                        required
                    />
                    <InputError :message="errors.name" />
                </div>

                <div class="grid gap-2">
                    <Label for="logo_url">Logo URL</Label>
                    <Input
                        id="logo_url"
                        name="logo_url"
                        type="url"
                        data-test="payment-method-logo-url-input"
                        :placeholder="logoUrlPlaceholder"
                        :default-value="props.paymentMethod?.logoUrl"
                        required
                    />
                    <InputError :message="errors.logo_url" />
                </div>

                <div class="flex items-center gap-2">
                    <Checkbox
                        id="is_active"
                        name="is_active"
                        data-test="payment-method-is-active-input"
                        :default-value="props.paymentMethod?.isActive ?? true"
                    />
                    <Label for="is_active">Active</Label>
                </div>

                <DialogFooter class="gap-2">
                    <DialogClose as-child>
                        <Button variant="secondary"> Cancel </Button>
                    </DialogClose>

                    <Button
                        type="submit"
                        data-test="payment-method-submit"
                        :disabled="processing"
                    >
                        {{ isEditing ? 'Save' : 'Add payment method' }}
                    </Button>
                </DialogFooter>
            </Form>
        </DialogContent>
    </Dialog>
</template>
