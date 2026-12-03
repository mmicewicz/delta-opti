<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { Plus } from '@lucide/vue';
import { computed, ref } from 'vue';
import CategoryDeleteDialog from '@/components/admin/CategoryDeleteDialog.vue';
import CategoryFormDialog from '@/components/admin/CategoryFormDialog.vue';
import DataTable from '@/components/DataTable.vue';
import Heading from '@/components/Heading.vue';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardAction,
    CardContent,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import type { Category } from '@/types';
import { createColumns } from './columns';

type Props = {
    categories: Category[];
};

defineProps<Props>();

const formDialogOpen = ref(false);
const deleteDialogOpen = ref(false);
const categoryEditing = ref<Category | null>(null);
const categoryDeleting = ref<Category | null>(null);

const openCreateDialog = () => {
    categoryEditing.value = null;
    formDialogOpen.value = true;
};

const openEditDialog = (category: Category) => {
    categoryEditing.value = category;
    formDialogOpen.value = true;
};

const openDeleteDialog = (category: Category) => {
    categoryDeleting.value = category;
    deleteDialogOpen.value = true;
};

const columns = computed(() =>
    createColumns({
        onEdit: openEditDialog,
        onDelete: openDeleteDialog,
    }),
);
</script>

<template>
    <Head title="Categories" />

    <div class="flex flex-col space-y-6 p-4">
        <Heading
            title="Categories"
            description="Manage the main categories products are assigned to"
        />

        <Card>
            <CardHeader>
                <CardTitle>Categories</CardTitle>
                <CardAction>
                    <Button
                        data-test="category-add-button"
                        @click="openCreateDialog"
                    >
                        <Plus /> Add category
                    </Button>
                </CardAction>
            </CardHeader>
            <CardContent>
                <DataTable
                    :columns="columns"
                    :data="categories"
                    :on-row-click="openEditDialog"
                    empty-message="No categories found."
                />
            </CardContent>
        </Card>
    </div>

    <CategoryFormDialog
        v-model:open="formDialogOpen"
        :category="categoryEditing"
    />

    <CategoryDeleteDialog
        v-model:open="deleteDialogOpen"
        :category="categoryDeleting"
    />
</template>
