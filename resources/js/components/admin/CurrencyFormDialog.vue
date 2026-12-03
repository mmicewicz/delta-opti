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
import { store, update } from '@/routes/admin/currencies';
import type { Currency } from '@/types';

type Props = {
    open: boolean;
    currency: Currency | null;
};

const props = defineProps<Props>();
const emit = defineEmits<{
    'update:open': [value: boolean];
}>();

const formKey = ref(0);

const isEditing = computed(() => props.currency !== null);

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
                    isEditing ? update.form(props.currency!.id) : store.form()
                "
                class="space-y-6"
                v-slot="{ errors, processing }"
                @success="handleOpenChange(false)"
            >
                <DialogHeader>
                    <DialogTitle>
                        {{ isEditing ? 'Edit currency' : 'Add currency' }}
                    </DialogTitle>
                    <DialogDescription>
                        {{
                            isEditing
                                ? 'Update the currency details.'
                                : 'Add a new currency to the application.'
                        }}
                    </DialogDescription>
                </DialogHeader>

                <div class="grid gap-2">
                    <Label for="code">Code</Label>
                    <Input
                        id="code"
                        name="code"
                        data-test="currency-code-input"
                        placeholder="PLN"
                        maxlength="3"
                        class="uppercase"
                        :default-value="props.currency?.code"
                        required
                    />
                    <InputError :message="errors.code" />
                </div>

                <div class="grid gap-2">
                    <Label for="name">Name</Label>
                    <Input
                        id="name"
                        name="name"
                        data-test="currency-name-input"
                        placeholder="Polski złoty"
                        :default-value="props.currency?.name"
                        required
                    />
                    <InputError :message="errors.name" />
                </div>

                <div class="grid gap-2">
                    <Label for="symbol">Symbol</Label>
                    <Input
                        id="symbol"
                        name="symbol"
                        data-test="currency-symbol-input"
                        placeholder="zł"
                        :default-value="props.currency?.symbol"
                        required
                    />
                    <InputError :message="errors.symbol" />
                </div>

                <div class="flex items-center gap-2">
                    <Checkbox
                        id="is_active"
                        name="is_active"
                        data-test="currency-is-active-input"
                        :default-value="props.currency?.isActive ?? true"
                    />
                    <Label for="is_active">Active</Label>
                </div>
                <InputError :message="errors.is_active" />

                <div class="grid gap-1">
                    <div class="flex items-center gap-2">
                        <Checkbox
                            id="is_default"
                            name="is_default"
                            data-test="currency-is-default-input"
                            :default-value="props.currency?.isDefault ?? false"
                        />
                        <Label for="is_default">Default currency</Label>
                    </div>
                    <p class="text-xs text-muted-foreground">
                        Prices are entered and shown in the default currency.
                        Only one currency can be the default one.
                    </p>
                    <InputError :message="errors.is_default" />
                </div>

                <DialogFooter class="gap-2">
                    <DialogClose as-child>
                        <Button variant="secondary"> Cancel </Button>
                    </DialogClose>

                    <Button
                        type="submit"
                        data-test="currency-submit"
                        :disabled="processing"
                    >
                        {{ isEditing ? 'Save' : 'Add currency' }}
                    </Button>
                </DialogFooter>
            </Form>
        </DialogContent>
    </Dialog>
</template>
