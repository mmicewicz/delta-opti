<?php

namespace App\Queries\Carts;

use App\Models\Cart;
use App\Models\CartItem;
use App\Queries\ProductPrices\ListCurrentProductPrices;
use App\Services\PricingService;
use Illuminate\Support\Collection;

class ShowCart
{
    public function __construct(
        private readonly ListCurrentProductPrices $listCurrentProductPrices,
        private readonly PricingService $pricingService,
    ) {}

    /**
     * Get the full cart with its reserved products at the current price in
     * the cart's currency, shaped for the cart details in the admin panel.
     * A product without a price in that currency has null amounts and is
     * left out of the totals. Amounts are in the minor unit.
     *
     * @return array{id: int, number: string, currencyCode: string, totalNet: int, totalGross: int, items: Collection<int, array{id: int, productId: int, productName: string, productSku: string, quantity: int, taxRate: int|null, net: int|null, gross: int|null}>, createdAt: string|null, updatedAt: string|null}
     */
    public function handle(Cart $cart): array
    {
        $cart->loadMissing(['currency:id,code', 'items.product:id,name,sku']);

        /** @var list<int> $productIds */
        $productIds = $cart->items->pluck('product_id')->all();
        $currentPrices = $this->listCurrentProductPrices->handle($productIds)->all();
        $totals = $this->pricingService->cartTotals($cart, $currentPrices);

        return [
            'id' => $cart->id,
            'number' => $cart->number,
            'currencyCode' => $cart->currency->code,
            'totalNet' => $totals['net'],
            'totalGross' => $totals['gross'],
            'items' => $cart->items
                ->map(function (CartItem $item) use ($cart, $currentPrices): array {
                    $price = $this->pricingService->unitPrice($cart, $item, $currentPrices);

                    return [
                        'id' => $item->id,
                        'productId' => $item->product_id,
                        'productName' => $item->product->name,
                        'productSku' => $item->product->sku,
                        'quantity' => $item->quantity,
                        'taxRate' => $price['taxRate'] ?? null,
                        'net' => $price['net'] ?? null,
                        'gross' => $price['gross'] ?? null,
                    ];
                }),
            'createdAt' => $cart->created_at?->toIso8601String(),
            'updatedAt' => $cart->updated_at?->toIso8601String(),
        ];
    }
}
