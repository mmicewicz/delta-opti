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
