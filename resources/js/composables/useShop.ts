import { usePage } from '@inertiajs/vue3';
import type { ComputedRef } from 'vue';
import { computed } from 'vue';
import type { ShopSharedData } from '@/types';

const emptyShop: ShopSharedData = {
    categories: [],
    currencies: [],
    currency: null,
    purchaseType: 'private',
    cartItemsCount: 0,
};

/**
 * The shop data the server shares with every shop page: categories,
 * currencies, the buyer's currency and the units in their cart.
 */
export function useShop(): ComputedRef<ShopSharedData> {
    const page = usePage();

    return computed(
        () => (page.props.shop as ShopSharedData | undefined) ?? emptyShop,
    );
}
