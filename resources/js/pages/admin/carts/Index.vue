<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ChevronLeft, ChevronRight } from '@lucide/vue';
import { ref } from 'vue';
import CartDeleteDialog from '@/components/admin/CartDeleteDialog.vue';
import CartDetailsDialog from '@/components/admin/CartDetailsDialog.vue';
import DataTable from '@/components/DataTable.vue';
import Heading from '@/components/Heading.vue';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardFooter,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import type { CartListItem, Paginated } from '@/types';
import { createColumns } from './columns';

type Props = {
    carts: Paginated<CartListItem>;
};

defineProps<Props>();

const detailsDialogOpen = ref(false);
const deleteDialogOpen = ref(false);
const cartShownId = ref<number | null>(null);
const cartDeleting = ref<CartListItem | null>(null);

const openDetailsDialog = (cart: CartListItem) => {
    cartShownId.value = cart.id;
    detailsDialogOpen.value = true;
};

const openDeleteDialog = (cart: CartListItem) => {
    cartDeleting.value = cart;
    deleteDialogOpen.value = true;
};

const columns = createColumns({
    onShow: openDetailsDialog,
    onDelete: openDeleteDialog,
});
</script>

<template>
    <Head title="Carts" />

    <div class="flex flex-col space-y-6 p-4">
        <Heading
            title="Carts"
            description="Products reserved by buyers who have not placed the order yet"
        />

        <Card>
            <CardHeader>
                <CardTitle>Carts</CardTitle>
            </CardHeader>
            <CardContent>
                <DataTable
                    :columns="columns"
                    :data="carts.data"
                    :on-row-click="openDetailsDialog"
                    empty-message="No carts found."
                />
            </CardContent>
            <CardFooter
                v-if="carts.last_page > 1"
                class="flex items-center justify-between gap-2"
            >
                <span class="text-sm text-muted-foreground">
                    {{ carts.from }}–{{ carts.to }} of {{ carts.total }}
                </span>
                <div class="flex gap-2">
                    <Button
                        variant="outline"
                        size="sm"
                        :disabled="!carts.prev_page_url"
                        :as="carts.prev_page_url ? Link : 'button'"
                        :href="carts.prev_page_url ?? undefined"
                        preserve-scroll
                        preserve-state
                    >
                        <ChevronLeft /> Previous
                    </Button>
                    <Button
                        variant="outline"
                        size="sm"
                        :disabled="!carts.next_page_url"
                        :as="carts.next_page_url ? Link : 'button'"
                        :href="carts.next_page_url ?? undefined"
                        preserve-scroll
                        preserve-state
                    >
                        Next <ChevronRight />
                    </Button>
                </div>
            </CardFooter>
        </Card>
    </div>

    <CartDetailsDialog
        v-model:open="detailsDialogOpen"
        :cart-id="cartShownId"
    />

    <CartDeleteDialog v-model:open="deleteDialogOpen" :cart="cartDeleting" />
</template>
