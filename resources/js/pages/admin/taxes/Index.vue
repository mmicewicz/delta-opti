<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { Plus } from '@lucide/vue';
import { computed, ref } from 'vue';
import TaxDeleteDialog from '@/components/admin/TaxDeleteDialog.vue';
import TaxFormDialog from '@/components/admin/TaxFormDialog.vue';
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
import type { Tax } from '@/types';
import { createColumns } from './columns';

type Props = {
    taxes: Tax[];
};

defineProps<Props>();

const formDialogOpen = ref(false);
const deleteDialogOpen = ref(false);
const taxEditing = ref<Tax | null>(null);
const taxDeleting = ref<Tax | null>(null);

const openCreateDialog = () => {
    taxEditing.value = null;
    formDialogOpen.value = true;
};

const openEditDialog = (tax: Tax) => {
    taxEditing.value = tax;
    formDialogOpen.value = true;
};

const openDeleteDialog = (tax: Tax) => {
    taxDeleting.value = tax;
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
    <Head title="Taxes" />

    <div class="flex flex-col space-y-6 p-4">
        <Heading
            title="Taxes"
            description="Manage the VAT rates available in the application"
        />

        <Card>
            <CardHeader>
                <CardTitle>Taxes</CardTitle>
                <CardAction>
                    <Button
                        data-test="tax-add-button"
                        @click="openCreateDialog"
                    >
                        <Plus /> Add tax
                    </Button>
                </CardAction>
            </CardHeader>
            <CardContent>
                <DataTable
                    :columns="columns"
                    :data="taxes"
                    :on-row-click="openEditDialog"
                    empty-message="No taxes found."
                />
            </CardContent>
        </Card>
    </div>

    <TaxFormDialog v-model:open="formDialogOpen" :tax="taxEditing" />

    <TaxDeleteDialog v-model:open="deleteDialogOpen" :tax="taxDeleting" />
</template>
