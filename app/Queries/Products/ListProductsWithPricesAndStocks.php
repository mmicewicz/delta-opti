<?php

namespace App\Queries\Products;

use App\Data\SortData;
use App\Queries\ProductPrices\ListCurrentProductPrices;
use App\Queries\ProductStocks\ListProductStocks;
use App\Queries\ProductStocks\ListReservedUnits;
use Illuminate\Pagination\LengthAwarePaginator;

class ListProductsWithPricesAndStocks
{
    public function __construct(
        private readonly ListProducts $listProducts,
        private readonly ListCurrentProductPrices $listCurrentProductPrices,
        private readonly ListProductStocks $listProductStocks,
        private readonly ListReservedUnits $listReservedUnits,
    ) {}

    /**
     * Get a page of products with their current price in every currency and
     * their stock in every place, plus the units reserved in carts and in
     * unfulfilled orders. Products, prices and stock stay separate
     * reads, so each can be cached on its own; this query only joins them
     * for one page of the admin listing.
     *
     * @return LengthAwarePaginator<int, array{id: int, defaultCategoryId: int|null, name: string, sku: string, slug: string, shortDescription: string|null, description: string|null, images: list<array{path: string, url: string}>, isPromotion: bool, isFeatured: bool, isInSlider: bool, currentPrices: list<array{currencyId: int, taxId: int|null, taxRate: int, net: int, gross: int, createdAt: string|null}>, stocks: list<array{placeId: int, quantity: int}>, reserved: array{inCarts: int, inOrders: int}}>
     */
    public function handle(?string $search = null, SortData $sort = new SortData, int $perPage = 15): LengthAwarePaginator
    {
        $products = $this->listProducts->handle($search, $sort, $perPage);

        /** @var list<int> $productIds */
        $productIds = array_column($products->items(), 'id');
        $currentPrices = $this->listCurrentProductPrices->handle($productIds);
        $stocks = $this->listProductStocks->handle($productIds);
        $reserved = $this->listReservedUnits->handle($productIds);

        return $products->through(fn (array $product): array => [
            ...$product,
            'currentPrices' => $currentPrices->get($product['id'], []),
            'stocks' => $stocks->get($product['id'], []),
            'reserved' => $reserved->get($product['id'], ['inCarts' => 0, 'inOrders' => 0]),
        ]);
    }
}
