import type { ComputedRef, Ref } from 'vue';
import { computed, ref } from 'vue';
import { index as exchangeRatesIndex } from '@/routes/admin/exchange-rates';
import type { ExchangeRates } from '@/types';

type LoadStatus = 'idle' | 'loading' | 'loaded' | 'failed';

export type UseExchangeRatesReturn = {
    exchangeRates: Ref<ExchangeRates | null>;
    loading: ComputedRef<boolean>;
    failed: ComputedRef<boolean>;
    hasRate: (currencyCode: string) => boolean;
    rateBetween: (fromCode: string, toCode: string) => number | null;
    convert: (
        minorUnits: number,
        fromCode: string,
        toCode: string,
    ) => number | null;
    reload: () => Promise<void>;
};

/**
 * The rates are the same for every component, so they are fetched once
 * and shared.
 */
const exchangeRates = ref<ExchangeRates | null>(null);
const status = ref<LoadStatus>('idle');
let pendingRequest: Promise<void> | null = null;

async function fetchExchangeRates(): Promise<void> {
    status.value = 'loading';

    try {
        const response = await fetch(exchangeRatesIndex.url(), {
            headers: {
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
        });

        if (!response.ok) {
            throw new Error(
                `Exchange rates request failed: ${response.status}`,
            );
        }

        exchangeRates.value = (await response.json()) as ExchangeRates;
        status.value = 'loaded';
    } catch {
        status.value = 'failed';
    } finally {
        pendingRequest = null;
    }
}

function load(force = false): Promise<void> {
    if (!force && (status.value === 'loaded' || pendingRequest)) {
        return pendingRequest ?? Promise.resolve();
    }

    pendingRequest = fetchExchangeRates();

    return pendingRequest;
}

/**
 * Convert prices between currencies with the average NBP exchange rates
 * (table A). NBP quotes every currency in PLN, so any pair is converted
 * through PLN. Amounts are in the minor unit (grosze, cents).
 */
export function useExchangeRates(): UseExchangeRatesReturn {
    void load();

    const rateOf = (currencyCode: string): number | null =>
        exchangeRates.value?.rates[currencyCode] ?? null;

    const hasRate = (currencyCode: string): boolean =>
        rateOf(currencyCode) !== null;

    /**
     * How many units of the "to" currency one unit of the "from" currency
     * is worth.
     */
    const rateBetween = (fromCode: string, toCode: string): number | null => {
        const from = rateOf(fromCode);
        const to = rateOf(toCode);

        return from === null || to === null || to === 0 ? null : from / to;
    };

    const convert = (
        minorUnits: number,
        fromCode: string,
        toCode: string,
    ): number | null => {
        const rate = rateBetween(fromCode, toCode);

        return rate === null ? null : Math.round(minorUnits * rate);
    };

    return {
        exchangeRates,
        loading: computed(() => status.value === 'loading'),
        failed: computed(() => status.value === 'failed'),
        hasRate,
        rateBetween,
        convert,
        reload: () => load(true),
    };
}
