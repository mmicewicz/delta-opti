<?php

namespace App\Actions\PaymentMethods;

use App\Data\PaymentMethodData;
use App\Models\PaymentMethod;

class CreatePaymentMethod
{
    /**
     * Create a new payment method.
     */
    public function handle(PaymentMethodData $data): PaymentMethod
    {
        return PaymentMethod::create([
            'name' => $data->name,
            'logo_url' => $data->logoUrl,
            'is_active' => $data->isActive,
        ]);
    }
}
