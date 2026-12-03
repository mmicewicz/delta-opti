import type { Ref } from 'vue';
import { ref, watch } from 'vue';
import type { UseExchangeRatesReturn } from '@/composables/useExchangeRates';
import { useExchangeRates } from '@/composables/useExchangeRates';
import type { UsePriceCalculatorReturn } from '@/composables/usePriceCalculator';
import { usePriceCalculator } from '@/composables/usePriceCalculator';
import type { PriceCurrency, ProductCurrentPrice } from '@/types';

/**
 * "nbp": the price follows the default currency price through the NBP
 * rate. "manual": the price was typed in and is left as it is.
 */
export type CurrencyPriceMode = 'nbp' | 'manual';

export type CurrencyPrice = {
    currency: PriceCurrency;
    isDefault: boolean;
    calculator: UsePriceCalculatorReturn;
    mode: Ref<CurrencyPriceMode>;
};

export type UseCurrencyPricesOptions = {
    currencies: PriceCurrency[];
    /** The VAT rate shared by every currency. */
    taxRate: Ref<number | null>;
    /** Current prices of the product, one per currency. */
    currentPrices: ProductCurrentPrice[];
};

export type UseCurrencyPricesReturn = {
    prices: CurrencyPrice[];
    defaultPrice: CurrencyPrice | null;
    exchange: UseExchangeRatesReturn;
    setNet: (price: CurrencyPrice, value: string | number) => void;
    setGross: (price: CurrencyPrice, value: string | number) => void;
    calculateFromNbp: (price: CurrencyPrice) => void;
};

/**
 * Prices of one product in every active currency. The
 * default currency price is the source: other currencies follow it
 * through the NBP rates until their price is typed in by hand. A currency
 * that already has a stored price starts as manual, so opening the form
 * never silently changes it.
 */
export function useCurrencyPrices(
    options: UseCurrencyPricesOptions,
): UseCurrencyPricesReturn {
    const exchange = useExchangeRates();
    const defaultCurrency =
        options.currencies.find((currency) => currency.isDefault) ??
        options.currencies[0] ??
        null;

    const prices: CurrencyPrice[] = options.currencies.map((currency) => {
        const current = options.currentPrices.find(
            (price) => price.currencyId === currency.id,
        );
        const isDefault = currency.id === defaultCurrency?.id;

        return {
            currency,
            isDefault,
            calculator: usePriceCalculator({
                net: current?.net,
                gross: current?.gross,
                taxRate: options.taxRate,
            }),
            mode: ref<CurrencyPriceMode>(
                isDefault || current ? 'manual' : 'nbp',
            ),
        };
    });

    const defaultPrice = prices.find((price) => price.isDefault) ?? null;

    const calculate = (price: CurrencyPrice): void => {
        if (!defaultPrice || price.isDefault) {
            return;
        }

        const baseNet = defaultPrice.calculator.netMinor.value;

        if (baseNet === null) {
            price.calculator.setNetMinor(null);

            return;
        }

        const converted = exchange.convert(
            baseNet,
            defaultPrice.currency.code,
            price.currency.code,
        );

        if (converted !== null) {
            price.calculator.setNetMinor(converted);
        }
    };

    const calculateFollowingPrices = (): void => {
        prices.filter((price) => price.mode.value === 'nbp').forEach(calculate);
    };

    watch(
        [
            () => defaultPrice?.calculator.netMinor.value,
            () => exchange.exchangeRates.value,
        ],
        calculateFollowingPrices,
        { immediate: true },
    );

    const setNet = (price: CurrencyPrice, value: string | number): void => {
        if (!price.isDefault) {
            price.mode.value = 'manual';
        }

        price.calculator.setNet(value);
    };

    const setGross = (price: CurrencyPrice, value: string | number): void => {
        if (!price.isDefault) {
            price.mode.value = 'manual';
        }

        price.calculator.setGross(value);
    };

    const calculateFromNbp = (price: CurrencyPrice): void => {
        if (price.isDefault) {
            return;
        }

        price.mode.value = 'nbp';
        calculate(price);
    };

    return {
        prices,
        defaultPrice,
        exchange,
        setNet,
        setGross,
        calculateFromNbp,
    };
}
