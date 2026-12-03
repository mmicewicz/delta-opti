<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ChevronLeft, ChevronRight } from '@lucide/vue';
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
import type { Cart, Paginated } from '@/types';
import { createColumns } from './columns';

type Props = {
    carts: Paginated<Cart>;
};

defineProps<Props>();

const columns = createColumns();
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
</template>
