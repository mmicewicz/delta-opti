<script setup lang="ts">
import { useHttp } from '@inertiajs/vue3';
import { ref, watch } from 'vue';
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
import { formatDateTime } from '@/lib/orders';
import { show } from '@/routes/admin/carts';
import type { Cart } from '@/types';

type Props = {
    open: boolean;
    cartId: number | null;
};

const props = defineProps<Props>();
const emit = defineEmits<{
    'update:open': [value: boolean];
}>();

const http = useHttp<Record<string, never>, Cart>();

const cart = ref<Cart | null>(null);
const failed = ref(false);

const quantityFormatter = new Intl.NumberFormat(MONEY_LOCALE);

const load = async (cartId: number): Promise<void> => {
    http.cancel();
    cart.value = null;
    failed.value = false;

    try {
        cart.value = await http.get(show.url(cartId));
    } catch {
        failed.value = true;
    }
};

watch(
    () => [props.open, props.cartId] as const,
    ([open, cartId]) => {
        if (open && cartId !== null) {
            void load(cartId);
        }
    },
    { immediate: true },
);

const money = (amount: number | null): string =>
    amount !== null && cart.value
        ? formatMoney(amount, cart.value.currencyCode)
        : '—';
</script>

<template>
    <Dialog :open="props.open" @update:open="emit('update:open', $event)">
        <DialogContent
            class="max-h-[95vh] grid-cols-1 overflow-x-hidden overflow-y-auto sm:max-w-3xl"
            data-test="cart-details"
        >
            <DialogHeader>
                <DialogTitle>Cart #{{ cart?.id ?? props.cartId }}</DialogTitle>
                <DialogDescription>
                    Products at their current price; the order fixes the price.
                </DialogDescription>
            </DialogHeader>

            <div
                v-if="!cart && !failed"
                class="flex justify-center py-10 text-muted-foreground"
            >
                <Spinner />
            </div>

            <p v-else-if="failed" class="py-6 text-sm text-destructive">
                The cart could not be loaded.
            </p>

            <div v-else-if="cart" class="min-w-0 space-y-6">
                <dl class="grid gap-4 text-sm sm:grid-cols-3">
                    <div class="space-y-1">
                        <dt class="font-medium">Session</dt>
                        <dd
                            class="font-mono text-xs break-all text-muted-foreground"
                        >
                            {{ cart.sessionId }}
                        </dd>
                    </div>
                    <div class="space-y-1">
                        <dt class="font-medium">Created</dt>
                        <dd class="text-muted-foreground">
                            {{ formatDateTime(cart.createdAt) }}
                        </dd>
                    </div>
                    <div class="space-y-1">
                        <dt class="font-medium">Last change</dt>
                        <dd class="text-muted-foreground">
                            {{ formatDateTime(cart.updatedAt) }}
                        </dd>
                    </div>
                </dl>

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
                        <TableRow v-for="item in cart.items" :key="item.id">
                            <TableCell>
                                <div class="font-medium">
                                    {{ item.productName }}
                                </div>
                                <div
                                    class="font-mono text-xs text-muted-foreground"
                                >
                                    {{ item.productSku }}
                                </div>
                            </TableCell>
                            <TableCell class="text-right tabular-nums">
                                {{ quantityFormatter.format(item.quantity) }}
                            </TableCell>
                            <TableCell class="text-right tabular-nums">
                                {{
                                    item.taxRate !== null
                                        ? `${item.taxRate}%`
                                        : '—'
                                }}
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
                                {{
                                    money(
                                        item.gross !== null
                                            ? item.gross * item.quantity
                                            : null,
                                    )
                                }}
                            </TableCell>
                        </TableRow>
                    </TableBody>
                    <TableFooter>
                        <TableRow>
                            <TableCell colspan="3">Total</TableCell>
                            <TableCell class="text-right tabular-nums">
                                {{ money(cart.totalNet) }}
                            </TableCell>
                            <TableCell />
                            <TableCell
                                class="text-right font-medium tabular-nums"
                            >
                                {{ money(cart.totalGross) }}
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
