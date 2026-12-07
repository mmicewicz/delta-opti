<?php

use App\Services\PricingService;

test('the gross amount is the net amount with VAT, rounded to the minor unit', function (int $net, int $taxRate, int $gross) {
    expect((new PricingService)->grossFromNet($net, $taxRate))->toBe($gross);
})->with([
    '23% VAT' => [10000, 23, 12300],
    '8% VAT' => [4250, 8, 4590],
    '23% VAT rounded' => [2353, 23, 2894],
    '0% VAT' => [2000, 0, 2000],
]);

test('the net amount is the gross amount without VAT, rounded to the minor unit', function (int $gross, int $taxRate, int $net) {
    expect((new PricingService)->netFromGross($gross, $taxRate))->toBe($net);
})->with([
    '23% VAT' => [12300, 23, 10000],
    '23% VAT rounded' => [5400, 23, 4390],
    '5% VAT rounded' => [999, 5, 951],
    '0% VAT' => [2000, 0, 2000],
]);

test('net and gross amounts match when either one follows from the other at the VAT rate', function (int $net, int $gross, bool $matches) {
    expect((new PricingService)->amountsMatch($net, $gross, 23))->toBe($matches);
})->with([
    'gross calculated from net' => [2353, 2894, true],
    'net calculated from gross' => [4390, 5400, true],
    'a cent off' => [10000, 12301, false],
]);
