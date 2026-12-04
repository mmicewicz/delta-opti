<script setup lang="ts">
import { router, useHttp } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import InputError from '@/components/InputError.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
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
import { Spinner } from '@/components/ui/spinner';
import { MONEY_LOCALE } from '@/composables/useMoney';
import { show, store } from '@/routes/admin/orders/fulfilment';
import type { OrderFulfilment } from '@/types';

type Props = {
    open: boolean;
    orderId: number | null;
};

type FulfilmentItem = OrderFulfilment['items'][number];

const props = defineProps<Props>();
const emit = defineEmits<{
    'update:open': [value: boolean];
}>();

const http = useHttp<Record<string, never>, OrderFulfilment>();

const fulfilment = ref<OrderFulfilment | null>(null);
const failed = ref(false);
const processing = ref(false);
const serverError = ref<string | null>(null);
const sent = ref<Record<number, Record<number, number>>>({});

const quantityFormatter = new Intl.NumberFormat(MONEY_LOCALE);

const suggestShipments = (item: FulfilmentItem): Record<number, number> => {
    let left = item.quantity;

    return Object.fromEntries(
        [...item.stocks]
            .sort((first, second) => second.quantity - first.quantity)
            .map((stock) => {
                const quantity = Math.min(left, stock.quantity);
                left -= quantity;

                return [stock.placeId, quantity];
            }),
    );
};

const load = async (orderId: number): Promise<void> => {
    http.cancel();
    fulfilment.value = null;
    failed.value = false;
    serverError.value = null;

    try {
        const loaded = await http.get(show.url(orderId));
        sent.value = Object.fromEntries(
            loaded.items.map((item) => [item.id, suggestShipments(item)]),
        );
        fulfilment.value = loaded;
    } catch {
        failed.value = true;
    }
};

watch(
    () => [props.open, props.orderId] as const,
    ([open, orderId]) => {
        if (open && orderId !== null) {
            void load(orderId);
        }
    },
    { immediate: true },
);

const sentFor = (item: FulfilmentItem): number =>
    item.stocks.reduce(
        (sum, stock) => sum + (sent.value[item.id]?.[stock.placeId] || 0),
        0,
    );

const updateSent = (
    item: FulfilmentItem,
    placeId: number,
    value: string | number,
) => {
    const quantity = Math.max(0, Math.floor(Number(value) || 0));
    sent.value[item.id] = { ...sent.value[item.id], [placeId]: quantity };
};

const itemProblem = (item: FulfilmentItem): string | null => {
    const tooMany = item.stocks.find(
        (stock) => (sent.value[item.id]?.[stock.placeId] || 0) > stock.quantity,
    );

    if (tooMany) {
        return `${tooMany.placeName} holds only ${quantityFormatter.format(tooMany.quantity)} units.`;
    }

    const total = sentFor(item);

    if (total !== item.quantity) {
        return `Send exactly ${quantityFormatter.format(item.quantity)} units (now ${quantityFormatter.format(total)}).`;
    }

    return null;
};

const canFulfil = computed(
    () =>
        fulfilment.value !== null &&
        fulfilment.value.awaitsFulfilment &&
        fulfilment.value.items.every((item) => itemProblem(item) === null),
);

const fulfil = () => {
    const current = fulfilment.value;

    if (!current || !canFulfil.value) {
        return;
    }

    const shipments = current.items.flatMap((item) =>
        item.stocks
            .map((stock) => ({
                order_item_id: item.id,
                place_id: stock.placeId,
                quantity: sent.value[item.id]?.[stock.placeId] || 0,
            }))
            .filter((shipment) => shipment.quantity > 0),
    );

    router.post(
        store.url(current.id),
        { shipments },
        {
            preserveScroll: true,
            onStart: () => {
                processing.value = true;
                serverError.value = null;
            },
            onFinish: () => (processing.value = false),
            onSuccess: () => emit('update:open', false),
            onError: (errors) => {
                serverError.value =
                    errors.shipments ??
                    Object.values(errors)[0] ??
                    'The order could not be fulfilled.';
            },
        },
    );
};
</script>

<template>
    <Dialog :open="props.open" @update:open="emit('update:open', $event)">
        <DialogContent
            class="max-h-[95vh] grid-cols-1 overflow-x-hidden overflow-y-auto sm:max-w-3xl"
            data-test="order-fulfilment"
        >
            <DialogHeader>
                <DialogTitle>
                    Fulfil order
                    {{ fulfilment?.number ?? `#${props.orderId}` }}
                </DialogTitle>
                <DialogDescription>
                    Choose how many units to send from each place. The stock of
                    those places goes down when you confirm.
                </DialogDescription>
            </DialogHeader>

            <div
                v-if="!fulfilment && !failed"
                class="flex justify-center py-10 text-muted-foreground"
            >
                <Spinner />
            </div>

            <p v-else-if="failed" class="py-6 text-sm text-destructive">
                The order could not be loaded.
            </p>

            <div v-else-if="fulfilment" class="min-w-0 space-y-4">
                <p
                    v-if="!fulfilment.awaitsFulfilment"
                    class="text-sm text-muted-foreground"
                >
                    This order is not waiting for fulfilment.
                </p>

                <section
                    v-for="item in fulfilment.items"
                    :key="item.id"
                    class="space-y-3 rounded-lg border p-4"
                    data-test="fulfilment-item"
                >
                    <div
                        class="flex flex-wrap items-start justify-between gap-2"
                    >
                        <div>
                            <div class="font-medium">
                                {{ item.productName }}
                            </div>
                            <div
                                class="font-mono text-xs text-muted-foreground"
                            >
                                {{ item.productSku }}
                            </div>
                        </div>
                        <Badge
                            :variant="
                                itemProblem(item) ? 'destructive' : 'secondary'
                            "
                            class="tabular-nums"
                        >
                            {{ quantityFormatter.format(sentFor(item)) }} /
                            {{ quantityFormatter.format(item.quantity) }}
                        </Badge>
                    </div>

                    <p
                        v-if="!item.stocks.length"
                        class="text-sm text-muted-foreground"
                    >
                        Add a place first to send products from it.
                    </p>

                    <div
                        v-for="stock in item.stocks"
                        :key="stock.placeId"
                        class="grid items-center gap-2 sm:grid-cols-[1fr_8rem]"
                    >
                        <label
                            :for="`ship-${item.id}-${stock.placeId}`"
                            class="text-sm"
                        >
                            <span class="font-medium">{{
                                stock.placeName
                            }}</span>
                            <span class="text-muted-foreground">
                                · {{ quantityFormatter.format(stock.quantity) }}
                                in stock
                            </span>
                        </label>
                        <Input
                            :id="`ship-${item.id}-${stock.placeId}`"
                            type="number"
                            min="0"
                            :max="stock.quantity"
                            step="1"
                            inputmode="numeric"
                            class="text-right tabular-nums"
                            :disabled="
                                !fulfilment.awaitsFulfilment ||
                                stock.quantity === 0
                            "
                            :model-value="sent[item.id]?.[stock.placeId] ?? 0"
                            :data-test="`fulfilment-quantity-${item.id}-${stock.placeId}`"
                            @update:model-value="
                                updateSent(item, stock.placeId, $event)
                            "
                        />
                    </div>

                    <InputError
                        v-if="fulfilment.awaitsFulfilment"
                        :message="itemProblem(item) ?? undefined"
                    />
                </section>

                <InputError :message="serverError ?? undefined" />
            </div>

            <DialogFooter class="gap-2">
                <DialogClose as-child>
                    <Button variant="secondary">Cancel</Button>
                </DialogClose>
                <Button
                    :disabled="!canFulfil || processing"
                    data-test="fulfil-order-button"
                    @click="fulfil"
                >
                    <Spinner v-if="processing" />
                    Fulfil order
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
