<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { Plus } from '@lucide/vue';
import { computed, ref } from 'vue';
import CarrierDeleteDialog from '@/components/admin/CarrierDeleteDialog.vue';
import CarrierFormDialog from '@/components/admin/CarrierFormDialog.vue';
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
import type { Carrier } from '@/types';
import { createColumns } from './columns';

type Props = {
    carriers: Carrier[];
};

defineProps<Props>();

const formDialogOpen = ref(false);
const deleteDialogOpen = ref(false);
const carrierEditing = ref<Carrier | null>(null);
const carrierDeleting = ref<Carrier | null>(null);

const openCreateDialog = () => {
    carrierEditing.value = null;
    formDialogOpen.value = true;
};

const openEditDialog = (carrier: Carrier) => {
    carrierEditing.value = carrier;
    formDialogOpen.value = true;
};

const openDeleteDialog = (carrier: Carrier) => {
    carrierDeleting.value = carrier;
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
    <Head title="Carriers" />

    <div class="flex flex-col space-y-6 p-4">
        <Heading
            title="Carriers"
            description="Manage the carriers available for order delivery"
        />

        <Card>
            <CardHeader>
                <CardTitle>Carriers</CardTitle>
                <CardAction>
                    <Button
                        data-test="carrier-add-button"
                        @click="openCreateDialog"
                    >
                        <Plus /> Add carrier
                    </Button>
                </CardAction>
            </CardHeader>
            <CardContent>
                <DataTable
                    :columns="columns"
                    :data="carriers"
                    :on-row-click="openEditDialog"
                    empty-message="No carriers found."
                />
            </CardContent>
        </Card>
    </div>

    <CarrierFormDialog
        v-model:open="formDialogOpen"
        :carrier="carrierEditing"
    />

    <CarrierDeleteDialog
        v-model:open="deleteDialogOpen"
        :carrier="carrierDeleting"
    />
</template>
