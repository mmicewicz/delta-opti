<script setup lang="ts">
import { ChevronLeft, ChevronRight, RefreshCw } from '@lucide/vue';
import { computed, onMounted, ref, watch } from 'vue';
import InputError from '@/components/InputError.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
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
    TableEmpty,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import type { CurrencyPrice } from '@/composables/useCurrencyPrices';
import { useCurrencyPrices } from '@/composables/useCurrencyPrices';
import {
    formatMoney,
    MONEY_LOCALE,
    parseAmountToMinor,
} from '@/composables/useMoney';
import { usePriceHistory } from '@/composables/usePriceHistory';
import type { PriceCurrency, ProductCurrentPrice, Tax } from '@/types';

type Props = {
    taxes: Tax[];
    currencies: PriceCurrency[];
    productId: number | null;
    currentPrices: ProductCurrentPrice[];
    errors: Record<string, string>;
};

type PriceField = 'net' | 'gross' | 'tax_id' | 'currency_id';

const PRICE_FIELDS: PriceField[] = ['net', 'gross', 'tax_id', 'currency_id'];

const props = defineProps<Props>();

const defaultCurrency =
    props.currencies.find((currency) => currency.isDefault) ??
    props.currencies[0] ??
    null;

const defaultCurrentPrice =
    props.currentPrices.find(
        (price) => price.currencyId === defaultCurrency?.id,
    ) ?? null;

const defaultTax =
    props.taxes.find((tax) => tax.id === defaultCurrentPrice?.taxId) ??
    props.taxes.find((tax) => tax.rate === 23) ??
    props.taxes[0] ??
    null;

const taxId = ref<string>(defaultTax ? String(defaultTax.id) : '');
const taxRate = ref<number | null>(defaultTax?.rate ?? null);

const { prices, defaultPrice, exchange, setNet, setGross, calculateFromNbp } =
    useCurrencyPrices({
        currencies: props.currencies,
        taxRate,
        currentPrices: props.currentPrices,
    });

const selectedCurrencyId = ref<string>(
    defaultCurrency ? String(defaultCurrency.id) : '',
);

const selectedPrice = computed<CurrencyPrice | null>(
    () =>
        prices.find(
            (price) => String(price.currency.id) === selectedCurrencyId.value,
        ) ?? null,
);

const selectTax = (value: unknown) => {
    taxId.value = String(value);
    taxRate.value =
        props.taxes.find((tax) => String(tax.id) === taxId.value)?.rate ?? null;
};

const selectCurrency = (value: unknown) => {
    selectedCurrencyId.value = String(value);
};

/**
 * The server expects whole amounts in grosze. An amount that does not
 * parse is sent as typed, so validation can report it.
 */
const toRequestAmount = (value: string): string => {
    const minorUnits = parseAmountToMinor(value);

    return minorUnits === null ? value.trim() : String(minorUnits);
};

const fieldError = (price: CurrencyPrice, field: PriceField) =>
    props.errors[`prices.${price.currency.id}.${field}`];

const priceHasErrors = (price: CurrencyPrice): boolean =>
    PRICE_FIELDS.some((field) => Boolean(fieldError(price, field)));

watch(
    () => props.errors,
    () => {
        if (selectedPrice.value && priceHasErrors(selectedPrice.value)) {
            return;
        }

        const priceWithErrors = prices.find(priceHasErrors);

        if (priceWithErrors) {
            selectedCurrencyId.value = String(priceWithErrors.currency.id);
        }
    },
);

const amountLabel = (price: CurrencyPrice): string => {
    const net = price.calculator.netMinor.value;

    return net === null
        ? 'no price'
        : `${formatMoney(net, price.currency.code)} net`;
};

const rateFormatter = new Intl.NumberFormat(MONEY_LOCALE, {
    maximumFractionDigits: 4,
});

const rateLabel = computed(() => {
    if (!selectedPrice.value || !defaultPrice) {
        return null;
    }

    const rate = exchange.rateBetween(
        selectedPrice.value.currency.code,
        defaultPrice.currency.code,
    );

    if (rate === null) {
        return null;
    }

    return `1 ${selectedPrice.value.currency.code} = ${rateFormatter.format(rate)} ${defaultPrice.currency.code}, NBP ${exchange.exchangeRates.value?.date ?? ''}`;
});

/**
 * What the selected foreign price is worth in the default currency at the
 * NBP rate, e.g. "≈ 545,14 zł net / 670,52 zł gross".
 */
const defaultCurrencyValue = computed(() => {
    const price = selectedPrice.value;

    if (!price || price.isDefault || !defaultPrice) {
        return null;
    }

    const net = price.calculator.netMinor.value;
    const gross = price.calculator.grossMinor.value;

    if (net === null || gross === null) {
        return null;
    }

    const from = price.currency.code;
    const to = defaultPrice.currency.code;
    const netInDefault = exchange.convert(net, from, to);
    const grossInDefault = exchange.convert(gross, from, to);

    if (netInDefault === null || grossInDefault === null) {
        return null;
    }

    return `≈ ${formatMoney(netInDefault, to)} net / ${formatMoney(grossInDefault, to)} gross`;
});

const rateDescription = computed(() => {
    const price = selectedPrice.value;

    if (!price || price.isDefault) {
        return '';
    }

    const source =
        price.mode.value === 'nbp'
            ? `Calculated from the ${defaultPrice?.currency.code ?? ''} price.`
            : 'Price typed in by hand.';

    if (rateLabel.value) {
        return `${source} ${rateLabel.value}.`;
    }

    if (exchange.loading.value) {
        return `${source} Loading NBP rates…`;
    }

    if (exchange.failed.value) {
        return `${source} NBP rates are unavailable, type the price in by hand.`;
    }

    return `${source} NBP has no rate for ${price.currency.code}.`;
});

const history = props.productId
    ? usePriceHistory(props.productId, () => Number(selectedCurrencyId.value))
    : null;

onMounted(() => {
    if (selectedCurrencyId.value) {
        void history?.load(1);
    }
});

const formatDate = (value: string | null): string =>
    value
        ? new Date(value).toLocaleString(MONEY_LOCALE, {
              dateStyle: 'short',
              timeStyle: 'short',
          })
        : '—';
</script>

<template>
    <div class="min-w-0 space-y-4" data-test="product-prices">
        <template v-for="price in prices" :key="price.currency.id">
            <input
                type="hidden"
                :name="`prices[${price.currency.id}][currency_id]`"
                :value="price.currency.id"
            />
            <input
                type="hidden"
                :name="`prices[${price.currency.id}][tax_id]`"
                :value="taxId"
            />
            <input
                type="hidden"
                :name="`prices[${price.currency.id}][net]`"
                :value="toRequestAmount(price.calculator.net.value)"
            />
            <input
                type="hidden"
                :name="`prices[${price.currency.id}][gross]`"
                :value="toRequestAmount(price.calculator.gross.value)"
            />
        </template>

        <p v-if="!currencies.length" class="text-sm text-muted-foreground">
            Add an active currency first to set prices.
        </p>

        <template v-if="selectedPrice">
            <div class="grid min-w-0 gap-4 sm:grid-cols-2">
                <div class="grid min-w-0 gap-2">
                    <Label for="price-currency">Currency</Label>
                    <Select
                        :model-value="selectedCurrencyId"
                        @update:model-value="selectCurrency"
                    >
                        <SelectTrigger
                            id="price-currency"
                            class="w-full"
                            data-test="product-price-currency"
                        >
                            <SelectValue>
                                {{ selectedPrice.currency.code }} ·
                                {{ selectedPrice.currency.name }}
                            </SelectValue>
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem
                                v-for="price in prices"
                                :key="price.currency.id"
                                :value="String(price.currency.id)"
                            >
                                <span class="font-medium">
                                    {{ price.currency.code }}
                                </span>
                                <span class="text-muted-foreground">
                                    {{ amountLabel(price) }}
                                </span>
                                <Badge
                                    v-if="price.isDefault"
                                    variant="secondary"
                                >
                                    default
                                </Badge>
                                <Badge
                                    v-else-if="price.mode.value === 'nbp'"
                                    variant="outline"
                                >
                                    NBP
                                </Badge>
                                <Badge v-else variant="outline">manual</Badge>
                                <span
                                    v-if="priceHasErrors(price)"
                                    class="size-1.5 rounded-full bg-destructive"
                                />
                            </SelectItem>
                        </SelectContent>
                    </Select>
                    <InputError
                        :message="fieldError(selectedPrice, 'currency_id')"
                    />
                </div>

                <div class="grid min-w-0 gap-2">
                    <Label for="price-tax">VAT rate</Label>
                    <Select
                        :model-value="taxId"
                        @update:model-value="selectTax"
                    >
                        <SelectTrigger
                            id="price-tax"
                            class="w-full"
                            data-test="product-price-tax"
                        >
                            <SelectValue placeholder="Select VAT" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem
                                v-for="tax in taxes"
                                :key="tax.id"
                                :value="String(tax.id)"
                            >
                                {{ tax.name }}
                            </SelectItem>
                        </SelectContent>
                    </Select>
                    <InputError
                        :message="fieldError(selectedPrice, 'tax_id')"
                    />
                </div>

                <div class="grid min-w-0 gap-2">
                    <Label for="price-net">
                        Net price ({{ selectedPrice.currency.code }})
                    </Label>
                    <Input
                        id="price-net"
                        inputmode="decimal"
                        placeholder="0,00"
                        autocomplete="off"
                        data-test="product-price-net"
                        :model-value="selectedPrice.calculator.net.value"
                        @update:model-value="setNet(selectedPrice, $event)"
                    />
                    <InputError :message="fieldError(selectedPrice, 'net')" />
                </div>

                <div class="grid min-w-0 gap-2">
                    <Label for="price-gross">
                        Gross price ({{ selectedPrice.currency.code }})
                    </Label>
                    <Input
                        id="price-gross"
                        inputmode="decimal"
                        placeholder="0,00"
                        autocomplete="off"
                        data-test="product-price-gross"
                        :model-value="selectedPrice.calculator.gross.value"
                        @update:model-value="setGross(selectedPrice, $event)"
                    />
                    <InputError :message="fieldError(selectedPrice, 'gross')" />
                </div>
            </div>

            <div
                class="flex flex-wrap items-center justify-between gap-2 text-xs text-muted-foreground"
            >
                <template v-if="selectedPrice.isDefault">
                    <span>
                        Prices in other currencies follow this one through the
                        NBP rates unless typed in by hand.
                    </span>
                </template>
                <template v-else>
                    <span class="min-w-0">
                        <strong
                            v-if="defaultCurrencyValue"
                            class="mr-1 font-semibold text-foreground"
                            data-test="product-price-default-value"
                        >
                            {{ defaultCurrencyValue }}.
                        </strong>
                        {{ rateDescription }}
                    </span>
                    <Button
                        v-if="
                            selectedPrice.mode.value === 'manual' && rateLabel
                        "
                        type="button"
                        variant="outline"
                        size="sm"
                        data-test="product-price-nbp"
                        @click="calculateFromNbp(selectedPrice)"
                    >
                        <RefreshCw /> Calculate from NBP
                    </Button>
                    <Button
                        v-else-if="exchange.failed.value"
                        type="button"
                        variant="outline"
                        size="sm"
                        @click="exchange.reload()"
                    >
                        <RefreshCw /> Retry
                    </Button>
                </template>
            </div>

            <p class="text-xs text-muted-foreground">
                Saving a changed price adds it on top of the price history;
                earlier prices are kept.
            </p>

            <div v-if="history" class="min-w-0 space-y-2">
                <div class="flex items-center justify-between">
                    <h4 class="text-sm font-medium">
                        Price history ({{ selectedPrice.currency.code }})
                    </h4>
                    <Spinner v-if="history.loading.value" />
                </div>

                <div
                    class="min-w-0 rounded-md border transition-opacity"
                    :class="{ 'opacity-60': history.loading.value }"
                >
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead>Set at</TableHead>
                                <TableHead class="text-right">Net</TableHead>
                                <TableHead
                                    class="hidden text-right sm:table-cell"
                                >
                                    VAT
                                </TableHead>
                                <TableHead class="text-right">Gross</TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            <template v-if="history.entries.value.length">
                                <TableRow
                                    v-for="(entry, position) in history.entries
                                        .value"
                                    :key="entry.id"
                                >
                                    <TableCell>
                                        {{ formatDate(entry.createdAt) }}
                                        <span
                                            v-if="
                                                history.currentPage.value ===
                                                    1 && position === 0
                                            "
                                            class="ml-1 text-xs text-muted-foreground"
                                        >
                                            (current)
                                        </span>
                                    </TableCell>
                                    <TableCell class="text-right tabular-nums">
                                        {{
                                            formatMoney(
                                                entry.net,
                                                selectedPrice.currency.code,
                                            )
                                        }}
                                    </TableCell>
                                    <TableCell
                                        class="hidden text-right tabular-nums sm:table-cell"
                                    >
                                        {{ entry.taxRate }}%
                                    </TableCell>
                                    <TableCell class="text-right tabular-nums">
                                        {{
                                            formatMoney(
                                                entry.gross,
                                                selectedPrice.currency.code,
                                            )
                                        }}
                                    </TableCell>
                                </TableRow>
                            </template>
                            <TableEmpty v-else :colspan="4">
                                {{
                                    history.failed.value
                                        ? 'Could not load the price history.'
                                        : history.loaded.value
                                          ? 'No prices yet.'
                                          : 'Loading…'
                                }}
                            </TableEmpty>
                        </TableBody>
                    </Table>
                </div>

                <div
                    v-if="history.lastPage.value > 1"
                    class="flex flex-wrap items-center justify-between gap-2"
                >
                    <span class="text-sm text-muted-foreground">
                        Page {{ history.currentPage.value }} of
                        {{ history.lastPage.value }} ·
                        {{ history.total.value }} prices
                    </span>
                    <div class="flex gap-2">
                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            data-test="product-price-history-prev"
                            :disabled="
                                history.loading.value ||
                                history.currentPage.value <= 1
                            "
                            @click="history.previousPage()"
                        >
                            <ChevronLeft /> Previous
                        </Button>
                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            data-test="product-price-history-next"
                            :disabled="
                                history.loading.value ||
                                history.currentPage.value >=
                                    history.lastPage.value
                            "
                            @click="history.nextPage()"
                        >
                            Next <ChevronRight />
                        </Button>
                    </div>
                </div>
            </div>
        </template>
    </div>
</template>
