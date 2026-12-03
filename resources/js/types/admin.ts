export type Currency = {
    id: number;
    code: string;
    name: string;
    symbol: string;
    isActive: boolean;
    isDefault: boolean;
};

/**
 * The default currency, shared with every page.
 */
export type DefaultCurrency = Pick<Currency, 'id' | 'code' | 'name' | 'symbol'>;

/**
 * An active currency a product can be priced in.
 */
export type PriceCurrency = Pick<
    Currency,
    'id' | 'code' | 'name' | 'symbol' | 'isDefault'
>;

export type Tax = {
    id: number;
    name: string;
    rate: number;
};

export type Place = {
    id: number;
    name: string;
    address: string;
    city: string;
    postalCode: string;
    country: string;
    phone: string | null;
    email: string | null;
};

export type PaymentMethod = {
    id: number;
    name: string;
    logoUrl: string;
    isActive: boolean;
};

export type Carrier = {
    id: number;
    name: string;
    logoUrl: string;
    isActive: boolean;
};

export type Category = {
    id: number;
    name: string;
    slug: string;
    isActive: boolean;
    productsCount: number;
};

export type ProductImage = {
    path: string;
    url: string;
};

/**
 * Amounts are whole numbers in the currency's minor unit (grosze).
 */
export type ProductCurrentPrice = {
    currencyId: number;
    taxId: number | null;
    taxRate: number;
    net: number;
    gross: number;
    createdAt: string | null;
};

/**
 * How many pieces of a product a place holds.
 */
export type ProductStock = {
    placeId: number;
    quantity: number;
};

export type Product = {
    id: number;
    defaultCategoryId: number | null;
    name: string;
    sku: string;
    slug: string;
    shortDescription: string | null;
    description: string | null;
    images: ProductImage[];
    isPromotion: boolean;
    isFeatured: boolean;
    currentPrices: ProductCurrentPrice[];
    stocks: ProductStock[];
};

/**
 * Amounts are whole numbers in the currency's minor unit (grosze).
 */
export type ProductPriceHistoryEntry = {
    id: number;
    taxRate: number;
    net: number;
    gross: number;
    createdAt: string | null;
};

export type ExchangeRates = {
    date: string;
    rates: Record<string, number>;
};

export type Paginated<T> = {
    data: T[];
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    from: number | null;
    to: number | null;
    prev_page_url: string | null;
    next_page_url: string | null;
};

export type OrderStatus =
    | 'ordered'
    | 'paid'
    | 'processing'
    | 'delivered'
    | 'cancelled';

/**
 * A product as it was ordered; amounts are per unit, in the minor unit.
 */
export type OrderItem = {
    id: number;
    productId: number | null;
    productName: string;
    productSku: string;
    currencyCode: string;
    taxRate: number;
    net: number;
    gross: number;
    quantity: number;
};

export type Order = {
    id: number;
    status: OrderStatus;
    statusLabel: string;
    firstName: string;
    lastName: string;
    email: string;
    phone: string;
    shippingAddress: string;
    shippingCity: string;
    shippingPostalCode: string;
    shippingCountry: string;
    billingName: string;
    billingCompany: string | null;
    billingTaxNumber: string | null;
    billingAddress: string;
    billingCity: string;
    billingPostalCode: string;
    billingCountry: string;
    paymentMethodName: string;
    carrierName: string;
    currencyCode: string | null;
    totalNet: number;
    totalGross: number;
    items: OrderItem[];
    createdAt: string | null;
};

/**
 * A product reserved in a cart, at its current price in the cart's
 * currency (null when it has none); amounts are per unit, in the minor unit.
 */
export type CartItem = {
    id: number;
    productId: number;
    productName: string;
    productSku: string;
    quantity: number;
    net: number | null;
    gross: number | null;
};

export type Cart = {
    id: number;
    sessionId: string;
    currencyCode: string;
    totalNet: number;
    totalGross: number;
    items: CartItem[];
    createdAt: string | null;
    updatedAt: string | null;
};
