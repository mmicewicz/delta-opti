<?php

namespace App\Models;

use Database\Factories\ProductPriceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One entry of a product's price history in a currency. Rows are only
 * ever added: the latest row per product and currency is the current
 * price. A product has one price everywhere; stock is kept per place.
 * Amounts are whole numbers in the currency's minor unit (grosze for
 * PLN: 12300 = 123,00 zł).
 *
 * @property int $id
 * @property int $product_id
 * @property int $currency_id
 * @property int|null $tax_id
 * @property int $tax_rate
 * @property int $net
 * @property int $gross
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['product_id', 'currency_id', 'tax_id', 'tax_rate', 'net', 'gross'])]
class ProductPrice extends Model
{
    /** @use HasFactory<ProductPriceFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tax_rate' => 'integer',
            'net' => 'integer',
            'gross' => 'integer',
        ];
    }

    /**
     * Calculate the gross amount from a net amount and a VAT rate, both
     * amounts in the minor unit.
     */
    public static function grossFromNet(int $net, int $taxRate): int
    {
        return (int) round($net * (100 + $taxRate) / 100);
    }

    /**
     * Calculate the net amount from a gross amount and a VAT rate, both
     * amounts in the minor unit.
     */
    public static function netFromGross(int $gross, int $taxRate): int
    {
        return (int) round($gross * 100 / (100 + $taxRate));
    }

    /**
     * Get the product the price belongs to.
     *
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * Get the currency the price is in.
     *
     * @return BelongsTo<Currency, $this>
     */
    public function currency(): BelongsTo
    {
        return $this->belongsTo(Currency::class);
    }

    /**
     * Get the VAT rate the price was set with.
     *
     * @return BelongsTo<Tax, $this>
     */
    public function tax(): BelongsTo
    {
        return $this->belongsTo(Tax::class);
    }
}
