<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { Plus } from '@lucide/vue';
import { computed, ref } from 'vue';
import PlaceDeleteDialog from '@/components/admin/PlaceDeleteDialog.vue';
import PlaceFormDialog from '@/components/admin/PlaceFormDialog.vue';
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
import type { Place } from '@/types';
import { createColumns } from './columns';

type Props = {
    places: Place[];
};

defineProps<Props>();

const formDialogOpen = ref(false);
const deleteDialogOpen = ref(false);
const placeEditing = ref<Place | null>(null);
const placeDeleting = ref<Place | null>(null);

const openCreateDialog = () => {
    placeEditing.value = null;
    formDialogOpen.value = true;
};

const openEditDialog = (place: Place) => {
    placeEditing.value = place;
    formDialogOpen.value = true;
};

const openDeleteDialog = (place: Place) => {
    placeDeleting.value = place;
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
    <Head title="Places" />

    <div class="flex flex-col space-y-6 p-4">
        <Heading
            title="Places"
            description="Manage the locations used for prices and stock levels"
        />

        <Card>
            <CardHeader>
                <CardTitle>Places</CardTitle>
                <CardAction>
                    <Button
                        data-test="place-add-button"
                        @click="openCreateDialog"
                    >
                        <Plus /> Add place
                    </Button>
                </CardAction>
            </CardHeader>
            <CardContent>
                <DataTable
                    :columns="columns"
                    :data="places"
                    :on-row-click="openEditDialog"
                    empty-message="No places found."
                />
            </CardContent>
        </Card>
    </div>

    <PlaceFormDialog v-model:open="formDialogOpen" :place="placeEditing" />

    <PlaceDeleteDialog v-model:open="deleteDialogOpen" :place="placeDeleting" />
</template>
