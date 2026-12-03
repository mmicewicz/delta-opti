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
import { store, update } from '@/routes/admin/categories';
import type { Category } from '@/types';

type Props = {
    open: boolean;
    category: Category | null;
};

const props = defineProps<Props>();
const emit = defineEmits<{
    'update:open': [value: boolean];
}>();

const formKey = ref(0);

const isEditing = computed(() => props.category !== null);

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
                    isEditing ? update.form(props.category!.id) : store.form()
                "
                class="space-y-6"
                v-slot="{ errors, processing }"
                @success="handleOpenChange(false)"
            >
                <DialogHeader>
                    <DialogTitle>
                        {{ isEditing ? 'Edit category' : 'Add category' }}
                    </DialogTitle>
                    <DialogDescription>
                        {{
                            isEditing
                                ? 'Update the category details.'
                                : 'Add a new category to the catalogue.'
                        }}
                    </DialogDescription>
                </DialogHeader>

                <div class="grid gap-2">
                    <Label for="name">Name</Label>
                    <Input
                        id="name"
                        name="name"
                        data-test="category-name-input"
                        placeholder="Electronics"
                        :default-value="props.category?.name"
                        required
                    />
                    <InputError :message="errors.name" />
                </div>

                <div class="grid gap-2">
                    <Label for="slug">URL</Label>
                    <Input
                        id="slug"
                        name="slug"
                        data-test="category-slug-input"
                        placeholder="Generated from the name"
                        :default-value="props.category?.slug"
                    />
                    <InputError :message="errors.slug" />
                </div>

                <div class="flex items-center gap-2">
                    <Checkbox
                        id="is_active"
                        name="is_active"
                        data-test="category-is-active-input"
                        :default-value="props.category?.isActive ?? true"
                    />
                    <Label for="is_active">Active</Label>
                </div>

                <DialogFooter class="gap-2">
                    <DialogClose as-child>
                        <Button variant="secondary"> Cancel </Button>
                    </DialogClose>

                    <Button
                        type="submit"
                        data-test="category-submit"
                        :disabled="processing"
                    >
                        {{ isEditing ? 'Save' : 'Add category' }}
                    </Button>
                </DialogFooter>
            </Form>
        </DialogContent>
    </Dialog>
</template>
