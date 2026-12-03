import { usePage } from '@inertiajs/vue3';
import type { ComputedRef } from 'vue';
import { computed } from 'vue';
import type { DefaultCurrency } from '@/types';

/**
 * The shop sells in Poland, so amounts use the Polish number format in
 * every currency: "1 234,56 zł", "12,30 €".
 */
export const MONEY_LOCALE = 'pl-PL';

const currencyFormatters = new Map<string, Intl.NumberFormat>();

const plainFormatter = new Intl.NumberFormat(MONEY_LOCALE, {
    minimumFractionDigits: 2,
    maximumFractionDigits: 2,
});

const inputFormatter = new Intl.NumberFormat(MONEY_LOCALE, {
    minimumFractionDigits: 2,
    maximumFractionDigits: 2,
    useGrouping: false,
});

function currencyFormatter(currencyCode: string): Intl.NumberFormat {
    let formatter = currencyFormatters.get(currencyCode);

    if (!formatter) {
        try {
            formatter = new Intl.NumberFormat(MONEY_LOCALE, {
                style: 'currency',
                currency: currencyCode,
            });
        } catch {
            // A code Intl does not know still gets a plain amount.
            formatter = plainFormatter;
        }

        currencyFormatters.set(currencyCode, formatter);
    }

    return formatter;
}

/**
 * Format an amount in the minor unit (grosze) with its currency.
 */
export function formatMoney(minorUnits: number, currencyCode: string): string {
    return currencyFormatter(currencyCode).format(minorUnits / 100);
}

/**
 * Format an amount in the minor unit for a text input: "1234,56".
 */
export function formatMinorForInput(minorUnits: number): string {
    return inputFormatter.format(minorUnits / 100);
}

/**
 * Parse a typed amount ("1 234,5", "1234.50") into the minor unit, or
 * null when it is not a usable amount. Money stays in whole numbers.
 */
export function parseAmountToMinor(value: string | number): number | null {
    const normalized = String(value)
        .replace(/[\s  ]/g, '')
        .replace(',', '.');

    if (normalized === '' || !/^\d*\.?\d*$/.test(normalized)) {
        return null;
    }

    const amount = Number(normalized);

    return Number.isFinite(amount) ? Math.round(amount * 100) : null;
}

export type UseMoneyReturn = {
    defaultCurrency: ComputedRef<DefaultCurrency | null>;
    formatMoney: typeof formatMoney;
    formatDefault: (minorUnits: number) => string;
};

/**
 * Format money in the default currency, shared by the server with every
 * page.
 */
export function useMoney(): UseMoneyReturn {
    const page = usePage();
    const defaultCurrency = computed(() => page.props.defaultCurrency);

    const formatDefault = (minorUnits: number): string =>
        defaultCurrency.value
            ? formatMoney(minorUnits, defaultCurrency.value.code)
            : plainFormatter.format(minorUnits / 100);

    return { defaultCurrency, formatMoney, formatDefault };
}
