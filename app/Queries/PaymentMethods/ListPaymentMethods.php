<?php

namespace App\Queries\PaymentMethods;

use App\Models\PaymentMethod;
use Illuminate\Support\Collection;

class ListPaymentMethods
{
    /**
     * Get all payment methods ordered by name, shaped for the admin listing.
     *
     * @return Collection<int, array{id: int, name: string, logoUrl: string, isActive: bool}>
     */
    public function handle(): Collection
    {
        return PaymentMethod::query()
            ->orderBy('name')
            ->get()
            ->map(fn (PaymentMethod $paymentMethod): array => [
                'id' => $paymentMethod->id,
                'name' => $paymentMethod->name,
                'logoUrl' => $paymentMethod->logo_url,
                'isActive' => $paymentMethod->is_active,
            ]);
    }
}
