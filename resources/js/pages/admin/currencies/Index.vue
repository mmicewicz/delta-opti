<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { Plus } from '@lucide/vue';
import { computed, ref } from 'vue';
import CurrencyDeleteDialog from '@/components/admin/CurrencyDeleteDialog.vue';
import CurrencyFormDialog from '@/components/admin/CurrencyFormDialog.vue';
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
import type { Currency } from '@/types';
import { createColumns } from './columns';

type Props = {
    currencies: Currency[];
};

defineProps<Props>();

const formDialogOpen = ref(false);
const deleteDialogOpen = ref(false);
const currencyEditing = ref<Currency | null>(null);
const currencyDeleting = ref<Currency | null>(null);

const openCreateDialog = () => {
    currencyEditing.value = null;
    formDialogOpen.value = true;
};

const openEditDialog = (currency: Currency) => {
    currencyEditing.value = currency;
    formDialogOpen.value = true;
};

const openDeleteDialog = (currency: Currency) => {
    currencyDeleting.value = currency;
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
    <Head title="Currencies" />

    <div class="flex flex-col space-y-6 p-4">
        <Heading
            title="Currencies"
            description="Manage the currencies available in the application"
        />

        <Card>
            <CardHeader>
                <CardTitle>Currencies</CardTitle>
                <CardAction>
                    <Button
                        data-test="currency-add-button"
                        @click="openCreateDialog"
                    >
                        <Plus /> Add currency
                    </Button>
                </CardAction>
            </CardHeader>
            <CardContent>
                <DataTable
                    :columns="columns"
                    :data="currencies"
                    :on-row-click="openEditDialog"
                    empty-message="No currencies found."
                />
            </CardContent>
        </Card>
    </div>

    <CurrencyFormDialog
        v-model:open="formDialogOpen"
        :currency="currencyEditing"
    />

    <CurrencyDeleteDialog
        v-model:open="deleteDialogOpen"
        :currency="currencyDeleting"
    />
</template>
