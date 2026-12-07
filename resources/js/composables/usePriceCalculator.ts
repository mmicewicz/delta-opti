import type { ComputedRef, Ref } from 'vue';
import { computed, isRef, ref, watch } from 'vue';
import {
    formatMinorForInput,
    parseAmountToMinor,
} from '@/composables/useMoney';

type PriceField = 'net' | 'gross';

export type UsePriceCalculatorOptions = {
    /** Initial net amount in the minor unit. */
    net?: number | null;
    /** Initial gross amount in the minor unit. */
    gross?: number | null;
    /** A VAT rate, or a ref to one shared by several calculators. */
    taxRate?: Ref<number | null> | number | null;
};

export type UsePriceCalculatorReturn = {
    net: Ref<string>;
    gross: Ref<string>;
    netMinor: ComputedRef<number | null>;
    grossMinor: ComputedRef<number | null>;
    taxRate: Ref<number | null>;
    setNet: (value: string | number) => void;
    setGross: (value: string | number) => void;
    setNetMinor: (minorUnits: number | null) => void;
    setTaxRate: (rate: number | null) => void;
};

/**
 * Same rounding as PricingService::grossFromNet() on the server.
 */
export function grossFromNet(net: number, taxRate: number): number {
    return Math.round((net * (100 + taxRate)) / 100);
}

/**
 * Same rounding as PricingService::netFromGross() on the server.
 */
export function netFromGross(gross: number, taxRate: number): number {
    return Math.round((gross * 100) / (100 + taxRate));
}

/**
 * Keep a net price, a gross price and a VAT rate in step: typing into
 * either amount recalculates the other one, and changing the VAT rate
 * recalculates from whichever amount the user typed last. The inputs hold
 * text as typed; netMinor and grossMinor are the amounts in grosze.
 */
export function usePriceCalculator(
    options: UsePriceCalculatorOptions = {},
): UsePriceCalculatorReturn {
    const toInput = (minorUnits: number | null | undefined): string =>
        minorUnits === null || minorUnits === undefined
            ? ''
            : formatMinorForInput(minorUnits);

    const net = ref(toInput(options.net));
    const gross = ref(toInput(options.gross));
    const taxRate = isRef(options.taxRate)
        ? options.taxRate
        : ref<number | null>(options.taxRate ?? null);
    const lastEdited = ref<PriceField>('net');

    const netMinor = computed(() => parseAmountToMinor(net.value));
    const grossMinor = computed(() => parseAmountToMinor(gross.value));

    const recalculate = (): void => {
        if (taxRate.value === null) {
            return;
        }

        if (lastEdited.value === 'net') {
            gross.value = toInput(
                netMinor.value === null
                    ? null
                    : grossFromNet(netMinor.value, taxRate.value),
            );

            return;
        }

        net.value = toInput(
            grossMinor.value === null
                ? null
                : netFromGross(grossMinor.value, taxRate.value),
        );
    };

    const setNet = (value: string | number): void => {
        net.value = String(value);
        lastEdited.value = 'net';
        recalculate();
    };

    const setGross = (value: string | number): void => {
        gross.value = String(value);
        lastEdited.value = 'gross';
        recalculate();
    };

    const setNetMinor = (minorUnits: number | null): void => {
        setNet(toInput(minorUnits));
    };

    const setTaxRate = (rate: number | null): void => {
        taxRate.value = rate;
    };

    watch(taxRate, recalculate, { flush: 'sync' });

    return {
        net,
        gross,
        netMinor,
        grossMinor,
        taxRate,
        setNet,
        setGross,
        setNetMinor,
        setTaxRate,
    };
}
