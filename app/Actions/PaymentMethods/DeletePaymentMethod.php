<?php

namespace App\Actions\PaymentMethods;

use App\Models\PaymentMethod;

class DeletePaymentMethod
{
    /**
     * Delete the given payment method.
     */
    public function handle(PaymentMethod $paymentMethod): void
    {
        $paymentMethod->delete();
    }
}
