<?php

namespace App\Queries\PaymentMethods;

use App\Enums\CacheKey;
use App\Models\PaymentMethod;
use Illuminate\Support\Collection;

class ListActivePaymentMethods
{
    /**
     * Get the payment methods a buyer can choose at checkout, ordered by
     * name.
     *
     * @return Collection<int, array{id: int, name: string, logoUrl: string}>
     */
    public function handle(): Collection
    {
        return collect(CacheKey::ActivePaymentMethods->remember(fn (): array => PaymentMethod::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get()
            ->map(fn (PaymentMethod $paymentMethod): array => [
                'id' => $paymentMethod->id,
                'name' => $paymentMethod->name,
                'logoUrl' => $paymentMethod->logo_url,
            ])
            ->all()));
    }
}
