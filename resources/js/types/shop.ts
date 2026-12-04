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
 * Who the buyer shops as: a company sees net prices first.
 */
export type PurchaseType = 'private' | 'company';

/**
 * A product price in one currency, amounts in the minor unit. A converted
 * price was calculated from the base price at the NBP rate; the others
 * were set for that currency.
 */
export type ShopPrice = {
    currencyId: number;
    taxRate: number;
    net: number;
    gross: number;
    isConverted: boolean;
};

/**
 * A product as shown on a shop product card, with its price in every
 * active currency.
 */
export type ShopProduct = {
    id: number;
    name: string;
    slug: string;
    categorySlug: string | null;
    shortDescription: string | null;
    imageUrl: string | null;
    isPromotion: boolean;
    prices: ShopPrice[];
};

/**
 * A product on its own shop page, with the units in stock across all
 * places.
 */
export type ShopProductDetails = ShopProduct & {
    sku: string;
    description: string | null;
    imageUrls: string[];
    category: Pick<ShopCategory, 'name' | 'slug'> | null;
    stock: number;
};

/**
 * What the server shares with every shop page.
 */
export type ShopSharedData = {
    categories: ShopCategory[];
    currencies: PriceCurrency[];
    currency: DefaultCurrency | null;
    purchaseType: PurchaseType;
    cartItemsCount: number;
};
