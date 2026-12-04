<?php

namespace App\Enums;

use Closure;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Support\Facades\Cache;

/**
 * The register of what the application keeps in the cache: each case is
 * a kind of entry with its key, its lifetime and the tags that flush it.
 * Entries are flushed by their tags whenever their data changes; the
 * lifetime only bounds what an unexpected change could leave behind.
 * Values are kept as plain arrays, since the cache unserializes no
 * classes.
 */
enum CacheKey: string
{
    case NbpExchangeRates = 'exchange-rates.nbp.table-a';
    case ActiveCurrencies = 'currencies.active';
    case DefaultCurrency = 'currencies.default';
    case ShopCategories = 'categories.shop';
    case ActiveCarriers = 'carriers.active';
    case ActivePaymentMethods = 'payment-methods.active';
    case HighlightedProducts = 'products.highlighted';
    case CategoryProducts = 'products.category';
    case SearchedProducts = 'products.search';
    case ShopProduct = 'products.shop';

    /**
     * Get how many seconds an entry lives. Anything holding prices lives
     * as long as the NBP rates they may be converted at.
     */
    public function ttl(): int
    {
        return match ($this) {
            self::NbpExchangeRates,
            self::HighlightedProducts,
            self::CategoryProducts,
            self::SearchedProducts,
            self::ShopProduct => 60 * 60,
            self::ActiveCurrencies,
            self::DefaultCurrency,
            self::ShopCategories,
            self::ActiveCarriers,
            self::ActivePaymentMethods => 60 * 60 * 24,
        };
    }

    /**
     * Get the tags of all the data an entry holds.
     *
     * @return list<CacheTag>
     */
    public function tags(): array
    {
        return match ($this) {
            self::NbpExchangeRates => [],
            self::ActiveCurrencies, self::DefaultCurrency => [CacheTag::Currencies],
            self::ShopCategories => [CacheTag::Categories],
            self::ActiveCarriers => [CacheTag::Carriers],
            self::ActivePaymentMethods => [CacheTag::PaymentMethods],
            self::HighlightedProducts,
            self::CategoryProducts,
            self::SearchedProducts,
            self::ShopProduct => [CacheTag::Products, CacheTag::Categories, CacheTag::Currencies, CacheTag::ExchangeRates],
        };
    }

    /**
     * Get the key of an entry, with the parts that tell entries of the same
     * kind apart, such as a product id or a page number.
     */
    public function key(int|string ...$parts): string
    {
        return implode(':', [$this->value, ...$parts]);
    }

    /**
     * Get an entry from the cache, or compute and store it. Reads are
     * memoized for the rest of the request.
     *
     * @template TValue
     *
     * @param  Closure(): TValue  $callback
     * @param  list<int|string>  $keyParts
     * @return TValue
     */
    public function remember(Closure $callback, array $keyParts = []): mixed
    {
        return $this->store()->remember($this->key(...$keyParts), $this->ttl(), $callback);
    }

    /**
     * Get the memoized cache store holding entries with this entry's tags.
     */
    public function store(): Repository
    {
        $tags = array_map(fn (CacheTag $tag): string => $tag->value, $this->tags());

        return $tags === [] ? Cache::memo() : Cache::memo()->tags($tags);
    }
}
