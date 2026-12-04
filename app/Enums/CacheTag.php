<?php

namespace App\Enums;

use Illuminate\Support\Facades\Cache;

/**
 * What a cached entry is made of. Every entry carries the tags of all the
 * data it holds, so changing any of it flushes the entry.
 */
enum CacheTag: string
{
    case Products = 'products';
    case Categories = 'categories';
    case Currencies = 'currencies';
    case ExchangeRates = 'exchange-rates';
    case Carriers = 'carriers';
    case PaymentMethods = 'payment-methods';

    /**
     * Remove every cached entry carrying this tag.
     */
    public function flush(): void
    {
        Cache::memo()->tags([$this->value])->flush();
    }
}
