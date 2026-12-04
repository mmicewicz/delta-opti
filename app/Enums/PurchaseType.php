<?php

namespace App\Enums;

use Illuminate\Contracts\Session\Session;

/**
 * Who the buyer shops as. A company sees net prices first, a private
 * buyer gross prices.
 */
enum PurchaseType: string
{
    case Private = 'private';
    case Company = 'company';

    /**
     * The session key holding the purchase type the buyer chose.
     */
    public const string SESSION_KEY = 'shop_purchase_type';

    /**
     * Get the purchase type the buyer chose, private when they did not.
     */
    public static function fromSession(Session $session): self
    {
        $value = $session->get(self::SESSION_KEY);

        return (is_string($value) ? self::tryFrom($value) : null) ?? self::Private;
    }
}
