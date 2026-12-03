<?php

namespace App\Actions\PaymentMethods;

use App\Data\PaymentMethodData;
use App\Models\PaymentMethod;

class UpdatePaymentMethod
{
    /**
     * Update the given payment method.
     */
    public function handle(PaymentMethod $paymentMethod, PaymentMethodData $data): PaymentMethod
    {
        $paymentMethod->update([
            'name' => $data->name,
            'logo_url' => $data->logoUrl,
            'is_active' => $data->isActive,
        ]);

        return $paymentMethod;
    }
}
