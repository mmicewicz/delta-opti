<?php

namespace App\Actions\PaymentMethods;

use App\Data\PaymentMethodData;
use App\Enums\CacheTag;
use App\Models\PaymentMethod;

class UpdatePaymentMethod
{
    /**
     * Update the given payment method and flush the cached payment
     * methods.
     */
    public function handle(PaymentMethod $paymentMethod, PaymentMethodData $data): PaymentMethod
    {
        $paymentMethod->update([
            'name' => $data->name,
            'logo_url' => $data->logoUrl,
            'is_active' => $data->isActive,
        ]);

        CacheTag::PaymentMethods->flush();

        return $paymentMethod;
    }
}
