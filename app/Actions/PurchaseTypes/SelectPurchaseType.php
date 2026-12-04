<?php

namespace App\Actions\PurchaseTypes;

use App\Enums\PurchaseType;
use Illuminate\Contracts\Session\Session;

class SelectPurchaseType
{
    /**
     * Remember whether the buyer shops as a private buyer or as a company.
     */
    public function handle(Session $session, PurchaseType $purchaseType): void
    {
        $session->put(PurchaseType::SESSION_KEY, $purchaseType->value);
    }
}
