<?php

namespace App\Actions\PaymentMethods;

use App\Enums\CacheTag;
use App\Models\PaymentMethod;

class DeletePaymentMethod
{
    /**
     * Delete the given payment method and flush the cached payment
     * methods.
     */
    public function handle(PaymentMethod $paymentMethod): void
    {
        $paymentMethod->delete();

        CacheTag::PaymentMethods->flush();
    }
}
