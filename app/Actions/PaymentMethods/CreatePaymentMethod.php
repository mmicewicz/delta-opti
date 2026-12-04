<?php

namespace App\Actions\PaymentMethods;

use App\Data\PaymentMethodData;
use App\Enums\CacheTag;
use App\Models\PaymentMethod;

class CreatePaymentMethod
{
    /**
     * Create a new payment method and flush the cached payment methods.
     */
    public function handle(PaymentMethodData $data): PaymentMethod
    {
        $paymentMethod = PaymentMethod::create([
            'name' => $data->name,
            'logo_url' => $data->logoUrl,
            'is_active' => $data->isActive,
        ]);

        CacheTag::PaymentMethods->flush();

        return $paymentMethod;
    }
}
