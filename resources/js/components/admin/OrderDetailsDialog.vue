<script setup lang="ts">
import { router, useHttp } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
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
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Spinner } from '@/components/ui/spinner';
import {
    Table,
    TableBody,
    TableCell,
    TableFooter,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { formatMoney, MONEY_LOCALE } from '@/composables/useMoney';
import { formatDateTime, orderStatusClasses } from '@/lib/orders';
import { show } from '@/routes/admin/orders';
import { update as updateStatus } from '@/routes/admin/orders/status';
import type { Order, OrderStatusOption } from '@/types';

type Props = {
    open: boolean;
    orderId: number | null;
    statuses: OrderStatusOption[];
};

const props = defineProps<Props>();
const emit = defineEmits<{
    'update:open': [value: boolean];
}>();

const http = useHttp<Record<string, never>, Order>();

const order = ref<Order | null>(null);
const failed = ref(false);
const savingStatus = ref(false);

const quantityFormatter = new Intl.NumberFormat(MONEY_LOCALE);

const load = async (orderId: number): Promise<void> => {
    http.cancel();
    order.value = null;
    failed.value = false;

    try {
        order.value = await http.get(show.url(orderId));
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

const changeStatus = (value: unknown) => {
    const current = order.value;
    const option = props.statuses.find((status) => status.value === value);

    if (!current || !option || option.value === current.status) {
        return;
    }

    router.patch(
        updateStatus.url(current.id),
        { status: option.value },
        {
            preserveScroll: true,
            preserveState: true,
            onStart: () => (savingStatus.value = true),
            onFinish: () => (savingStatus.value = false),
            onSuccess: () => {
                current.status = option.value;
                current.statusLabel = option.label;
            },
        },
    );
};

const money = (amount: number): string =>
    order.value ? formatMoney(amount, order.value.currencyCode) : '—';

const shippingLines = computed(() =>
    order.value
        ? [
              `${order.value.firstName} ${order.value.lastName}`,
              order.value.shippingAddress,
              `${order.value.shippingPostalCode} ${order.value.shippingCity}`,
              order.value.shippingCountry,
          ]
        : [],
);

const billingLines = computed(() =>
    order.value
        ? [
              order.value.billingName,
              order.value.billingAddress,
              `${order.value.billingPostalCode} ${order.value.billingCity}`,
              order.value.billingCountry,
          ]
        : [],
);
</script>

<template>
    <Dialog :open="props.open" @update:open="emit('update:open', $event)">
        <DialogContent
            class="max-h-[95vh] grid-cols-1 overflow-x-hidden overflow-y-auto sm:max-w-6xl"
            data-test="order-details"
        >
            <DialogHeader>
                <DialogTitle>
                    Order {{ order?.number ?? `#${props.orderId}` }}
                </DialogTitle>
                <DialogDescription>
                    {{
                        order
                            ? `Placed ${formatDateTime(order.createdAt)} · ${order.paidAt ? `paid ${formatDateTime(order.paidAt)}` : 'not paid'}`
                            : 'Loading the order…'
                    }}
                </DialogDescription>
            </DialogHeader>

            <div
                v-if="!order && !failed"
                class="flex justify-center py-10 text-muted-foreground"
            >
                <Spinner />
            </div>

            <p v-else-if="failed" class="py-6 text-sm text-destructive">
                The order could not be loaded.
            </p>

            <div v-else-if="order" class="min-w-0 space-y-6">
                <div class="flex flex-wrap items-end gap-3">
                    <div class="grid gap-2">
                        <Label for="order-status">Status</Label>
                        <Select
                            :model-value="order.status"
                            :disabled="savingStatus"
                            @update:model-value="changeStatus"
                        >
                            <SelectTrigger
                                id="order-status"
                                class="w-48"
                                data-test="order-status-select"
                            >
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem
                                    v-for="status in statuses"
                                    :key="status.value"
                                    :value="status.value"
                                    :disabled="
                                        !order.settableStatuses.includes(
                                            status.value,
                                        )
                                    "
                                >
                                    {{ status.label }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                    </div>
                    <Badge
                        variant="outline"
                        :class="['mb-2', orderStatusClasses[order.status]]"
                    >
                        {{ order.statusLabel }}
                    </Badge>
                    <Spinner
                        v-if="savingStatus"
                        class="mb-2.5 text-muted-foreground"
                    />
                </div>

                <div class="grid gap-6 text-sm sm:grid-cols-3">
                    <section class="space-y-1">
                        <h3 class="font-medium">Contact</h3>
                        <p>{{ order.firstName }} {{ order.lastName }}</p>
                        <p class="text-muted-foreground">{{ order.email }}</p>
                        <p class="text-muted-foreground">{{ order.phone }}</p>
                    </section>
                    <section class="space-y-1">
                        <h3 class="font-medium">Shipping address</h3>
                        <p
                            v-for="line in shippingLines"
                            :key="line"
                            class="text-muted-foreground"
                        >
                            {{ line }}
                        </p>
                    </section>
                    <section class="space-y-1">
                        <h3 class="font-medium">Invoice</h3>
                        <p
                            v-for="line in billingLines"
                            :key="line"
                            class="text-muted-foreground"
                        >
                            {{ line }}
                        </p>
                        <dl
                            class="grid grid-cols-[auto_1fr] gap-x-2 gap-y-1 pt-1"
                        >
                            <dt>Company</dt>
                            <dd class="text-muted-foreground">
                                {{ order.billingCompany ?? '—' }}
                            </dd>
                            <dt>Tax ID</dt>
                            <dd class="text-muted-foreground">
                                {{ order.billingTaxNumber ?? '—' }}
                            </dd>
                        </dl>
                    </section>
                    <section class="space-y-1">
                        <h3 class="font-medium">Payment</h3>
                        <p class="text-muted-foreground">
                            {{ order.paymentMethodName }}
                        </p>
                    </section>
                    <section class="space-y-1">
                        <h3 class="font-medium">Delivery</h3>
                        <p class="text-muted-foreground">
                            {{ order.carrierName }}
                        </p>
                    </section>
                    <section class="space-y-1">
                        <h3 class="font-medium">Fulfilment</h3>
                        <p class="text-muted-foreground">
                            {{
                                order.fulfilledAt
                                    ? `Fulfilled ${formatDateTime(order.fulfilledAt)}`
                                    : order.awaitsFulfilment
                                      ? 'Waiting; the products are reserved'
                                      : 'Not fulfilled'
                            }}
                        </p>
                    </section>
                </div>

                <Table>
                    <TableHeader>
                        <TableRow>
                            <TableHead>Product</TableHead>
                            <TableHead class="text-right">Qty</TableHead>
                            <TableHead class="text-right">VAT</TableHead>
                            <TableHead class="text-right">Net</TableHead>
                            <TableHead class="text-right">Gross</TableHead>
                            <TableHead class="text-right">Total</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow v-for="item in order.items" :key="item.id">
                            <TableCell>
                                <div class="font-medium">
                                    {{ item.productName }}
                                </div>
                                <div
                                    class="font-mono text-xs text-muted-foreground"
                                >
                                    {{ item.productSku }}
                                </div>
                                <div
                                    v-if="item.shipments.length"
                                    class="text-xs text-muted-foreground"
                                    data-test="order-item-shipments"
                                >
                                    Sent from
                                    {{
                                        item.shipments
                                            .map(
                                                (shipment) =>
                                                    `${shipment.placeName} (${quantityFormatter.format(shipment.quantity)})`,
                                            )
                                            .join(', ')
                                    }}
                                </div>
                            </TableCell>
                            <TableCell class="text-right tabular-nums">
                                {{ quantityFormatter.format(item.quantity) }}
                            </TableCell>
                            <TableCell class="text-right tabular-nums">
                                {{ item.taxRate }}%
                            </TableCell>
                            <TableCell class="text-right tabular-nums">
                                {{ money(item.net) }}
                            </TableCell>
                            <TableCell class="text-right tabular-nums">
                                {{ money(item.gross) }}
                            </TableCell>
                            <TableCell
                                class="text-right font-medium tabular-nums"
                            >
                                {{ money(item.gross * item.quantity) }}
                            </TableCell>
                        </TableRow>
                    </TableBody>
                    <TableFooter>
                        <TableRow>
                            <TableCell colspan="3">Total</TableCell>
                            <TableCell class="text-right tabular-nums">
                                {{ money(order.totalNet) }}
                            </TableCell>
                            <TableCell />
                            <TableCell
                                class="text-right font-medium tabular-nums"
                            >
                                {{ money(order.totalGross) }}
                            </TableCell>
                        </TableRow>
                    </TableFooter>
                </Table>
            </div>

            <DialogFooter>
                <DialogClose as-child>
                    <Button variant="secondary">Close</Button>
                </DialogClose>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
