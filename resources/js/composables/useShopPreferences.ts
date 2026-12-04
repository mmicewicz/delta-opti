import type { ComputedRef } from 'vue';
import { computed, ref } from 'vue';
import { useShop } from '@/composables/useShop';
import type { DefaultCurrency, PurchaseType, ShopPrice } from '@/types';

/**
 * The buyer's choices, shared by every component. They start from what
 * the server remembers in the session and then change in the page only:
 * switching them never reloads the page.
 */
const selectedCurrencyId = ref<number | null>(null);
const selectedPurchaseType = ref<PurchaseType | null>(null);

export type UseShopPreferencesReturn = {
    currency: ComputedRef<DefaultCurrency | null>;
    purchaseType: ComputedRef<PurchaseType>;
    showNet: ComputedRef<boolean>;
    priceOf: (prices: ShopPrice[]) => ShopPrice | null;
    selectCurrency: (currencyId: number) => void;
    selectPurchaseType: (purchaseType: PurchaseType) => void;
};

/**
 * How the buyer wants prices shown: in which currency, and net first (a
 * company) or gross first (a private buyer). Currencies only change how a
 * price is shown; every product has a price in every currency, set by
 * hand or converted at the NBP rate.
 */
export function useShopPreferences(): UseShopPreferencesReturn {
    const shop = useShop();

    selectedCurrencyId.value ??= shop.value.currency?.id ?? null;
    selectedPurchaseType.value ??= shop.value.purchaseType;

    const currency = computed(
        () =>
            shop.value.currencies.find(
                (option) => option.id === selectedCurrencyId.value,
            ) ?? shop.value.currency,
    );

    const purchaseType = computed(
        () => selectedPurchaseType.value ?? shop.value.purchaseType,
    );

    return {
        currency,
        purchaseType,
        showNet: computed(() => purchaseType.value === 'company'),
        priceOf: (prices) =>
            prices.find((price) => price.currencyId === currency.value?.id) ??
            null,
        selectCurrency: (currencyId) => {
            selectedCurrencyId.value = currencyId;
        },
        selectPurchaseType: (type) => {
            selectedPurchaseType.value = type;
        },
    };
}
