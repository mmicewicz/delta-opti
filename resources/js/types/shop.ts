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
 * A product on its own shop page, with the units the buyer can still add
 * to the cart: the stock across all places less what carts and orders
 * waiting for fulfilment reserve.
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

/**
 * A product in the buyer's cart: the card data with the units in the
 * cart and the most units the cart may hold, apart from what other carts
 * and orders reserve.
 */
export type ShopCartItem = ShopProduct & {
    sku: string;
    quantity: number;
    stock: number;
};

/**
 * An active carrier or payment method the buyer can choose at checkout.
 */
export type CheckoutOption = {
    id: number;
    name: string;
    logoUrl: string;
};

/**
 * What the buyer fills in at checkout. The fields are named after the
 * order columns; with the invoice to the shipping address, the invoice
 * fields are copied from it when the order is placed.
 */
export type CheckoutForm = {
    first_name: string;
    last_name: string;
    email: string;
    phone: string;
    shipping_address: string;
    shipping_city: string;
    shipping_postal_code: string;
    shipping_country: string;
    billing_same_as_shipping: boolean;
    billing_is_company: boolean;
    billing_name: string;
    billing_company: string;
    billing_tax_number: string;
    billing_address: string;
    billing_city: string;
    billing_postal_code: string;
    billing_country: string;
    carrier_id: number | null;
    payment_method_id: number | null;
};

/**
 * The steps from the cart to the placed order.
 */
export type CheckoutStep = 'cart' | 'details' | 'delivery' | 'payment';
