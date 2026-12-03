export type Currency = {
    id: number;
    code: string;
    name: string;
    symbol: string;
    isActive: boolean;
};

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
