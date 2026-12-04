import type { DefaultCurrency, PriceCurrency } from '@/types/admin';

/**
 * A category shown in the shop navigation.
 */
export type ShopCategory = {
    id: number;
    name: string;
    slug: string;
};

/**
 * A current price in the buyer's currency, amounts in the minor unit.
 */
export type ShopPrice = {
    taxRate: number;
    net: number;
    gross: number;
};

/**
 * A product as shown on a shop product card. The price is null when the
 * product has no price in the buyer's currency.
 */
export type ShopProduct = {
    id: number;
    name: string;
    slug: string;
    shortDescription: string | null;
    imageUrl: string | null;
    isPromotion: boolean;
    price: ShopPrice | null;
};

/**
 * A product on its own shop page.
 */
export type ShopProductDetails = ShopProduct & {
    sku: string;
    description: string | null;
    imageUrls: string[];
    category: Pick<ShopCategory, 'name' | 'slug'> | null;
};

/**
 * What the server shares with every shop page.
 */
export type ShopSharedData = {
    categories: ShopCategory[];
    currencies: PriceCurrency[];
    currency: DefaultCurrency | null;
    cartItemsCount: number;
};
