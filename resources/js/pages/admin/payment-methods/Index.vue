<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { Plus } from '@lucide/vue';
import { computed, ref } from 'vue';
import PaymentMethodDeleteDialog from '@/components/admin/PaymentMethodDeleteDialog.vue';
import PaymentMethodFormDialog from '@/components/admin/PaymentMethodFormDialog.vue';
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
import type { PaymentMethod } from '@/types';
import { createColumns } from './columns';

type Props = {
    paymentMethods: PaymentMethod[];
};

defineProps<Props>();

const formDialogOpen = ref(false);
const deleteDialogOpen = ref(false);
const paymentMethodEditing = ref<PaymentMethod | null>(null);
const paymentMethodDeleting = ref<PaymentMethod | null>(null);

const openCreateDialog = () => {
    paymentMethodEditing.value = null;
    formDialogOpen.value = true;
};

const openEditDialog = (paymentMethod: PaymentMethod) => {
    paymentMethodEditing.value = paymentMethod;
    formDialogOpen.value = true;
};

const openDeleteDialog = (paymentMethod: PaymentMethod) => {
    paymentMethodDeleting.value = paymentMethod;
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
    <Head title="Payment methods" />

    <div class="flex flex-col space-y-6 p-4">
        <Heading
            title="Payment methods"
            description="Manage the payment methods available in the checkout"
        />

        <Card>
            <CardHeader>
                <CardTitle>Payment methods</CardTitle>
                <CardAction>
                    <Button
                        data-test="payment-method-add-button"
                        @click="openCreateDialog"
                    >
                        <Plus /> Add payment method
                    </Button>
                </CardAction>
            </CardHeader>
            <CardContent>
                <DataTable
                    :columns="columns"
                    :data="paymentMethods"
                    :on-row-click="openEditDialog"
                    empty-message="No payment methods found."
                />
            </CardContent>
        </Card>
    </div>

    <PaymentMethodFormDialog
        v-model:open="formDialogOpen"
        :payment-method="paymentMethodEditing"
    />

    <PaymentMethodDeleteDialog
        v-model:open="deleteDialogOpen"
        :payment-method="paymentMethodDeleting"
    />
</template>
