import { useHttp } from '@inertiajs/vue3';
import type { ComputedRef, Ref } from 'vue';
import { computed, ref, watch } from 'vue';
import { index as productPricesIndex } from '@/routes/admin/products/prices';
import type { Paginated, ProductPriceHistoryEntry } from '@/types';

export type UsePriceHistoryReturn = {
    entries: Ref<ProductPriceHistoryEntry[]>;
    currentPage: Ref<number>;
    lastPage: Ref<number>;
    total: Ref<number>;
    loading: ComputedRef<boolean>;
    loaded: Ref<boolean>;
    failed: Ref<boolean>;
    load: (page?: number) => Promise<void>;
    nextPage: () => Promise<void>;
    previousPage: () => Promise<void>;
};

/**
 * Page through a product's price history in one currency.
 * Every page is fetched from the server on demand (5 entries per page),
 * without an Inertia visit, so the dialog showing it stays open. Switching
 * the currency loads the first page of that currency's history.
 */
export function usePriceHistory(
    productId: number,
    currencyId: () => number,
): UsePriceHistoryReturn {
    const http = useHttp<
        Record<string, never>,
        Paginated<ProductPriceHistoryEntry>
    >();

    const entries = ref<ProductPriceHistoryEntry[]>([]);
    const currentPage = ref(1);
    const lastPage = ref(1);
    const total = ref(0);
    const loaded = ref(false);
    const failed = ref(false);
    let latestRequest = 0;

    const load = async (page: number = currentPage.value): Promise<void> => {
        const request = ++latestRequest;

        http.cancel();
        failed.value = false;

        try {
            const response = await http.get(
                productPricesIndex.url(
                    {
                        product: productId,
                        currency: currencyId(),
                    },
                    { query: { page } },
                ),
            );

            if (request !== latestRequest) {
                return;
            }

            entries.value = response.data;
            currentPage.value = response.current_page;
            lastPage.value = response.last_page;
            total.value = response.total;
            loaded.value = true;
        } catch {
            if (request === latestRequest) {
                failed.value = true;
            }
        }
    };

    const nextPage = async (): Promise<void> => {
        if (currentPage.value < lastPage.value) {
            await load(currentPage.value + 1);
        }
    };

    const previousPage = async (): Promise<void> => {
        if (currentPage.value > 1) {
            await load(currentPage.value - 1);
        }
    };

    watch(currencyId, () => {
        void load(1);
    });

    return {
        entries,
        currentPage,
        lastPage,
        total,
        loading: computed(() => http.processing),
        loaded,
        failed,
        load,
        nextPage,
        previousPage,
    };
}
