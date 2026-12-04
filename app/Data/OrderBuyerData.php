<?php

namespace App\Data;

readonly class OrderBuyerData
{
    public function __construct(
        public string $firstName,
        public string $lastName,
        public string $email,
        public string $phone,
        public string $shippingAddress,
        public string $shippingCity,
        public string $shippingPostalCode,
        public string $shippingCountry,
        public string $billingName,
        public ?string $billingCompany,
        public ?string $billingTaxNumber,
        public string $billingAddress,
        public string $billingCity,
        public string $billingPostalCode,
        public string $billingCountry,
        public int $carrierId,
        public int $paymentMethodId,
    ) {
        //
    }
}
