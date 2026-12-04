<?php

namespace App\Http\Requests\Products;

use App\Data\ProductData;
use App\Data\ProductPriceData;
use App\Data\ProductStockData;
use App\Models\Product;
use App\Models\ProductPrice;
use App\Models\Tax;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class SaveProductRequest extends FormRequest
{
    /**
     * The most images a product may have.
     */
    public const int MAX_IMAGES = 10;

    /**
     * The highest accepted amount, in the minor unit (999 999 999,99 zł).
     */
    public const int MAX_AMOUNT = 99_999_999_999;

    /**
     * The highest stock a product may have in one place.
     */
    public const int MAX_QUANTITY = 1_000_000_000;

    /**
     * Normalize the input before validation: the SKU is uppercase, an empty
     * slug is built from the name, unchecked checkboxes are absent, a
     * currency whose price inputs were left empty gets no new price, and an
     * empty stock quantity means 0. Price amounts arrive in the minor unit
     * (grosze). Row keys are kept, so validation errors still point at the
     * right inputs.
     */
    protected function prepareForValidation(): void
    {
        $prices = $this->input('prices');
        $stocks = $this->input('stocks');

        $this->merge([
            'sku' => is_string($this->input('sku')) ? Str::upper(trim($this->input('sku'))) : $this->input('sku'),
            'slug' => $this->filled('slug') ? $this->input('slug') : Str::slug($this->string('name')->toString()),
            'is_promotion' => $this->boolean('is_promotion'),
            'is_featured' => $this->boolean('is_featured'),
            'is_in_slider' => $this->boolean('is_in_slider'),
            'prices' => is_array($prices)
                ? array_filter(
                    $prices,
                    fn (mixed $price): bool => ! is_array($price) || filled($price['net'] ?? null) || filled($price['gross'] ?? null),
                )
                : ($prices ?? []),
            'stocks' => is_array($stocks)
                ? array_map(
                    fn (mixed $stock): mixed => is_array($stock) && blank($stock['quantity'] ?? null)
                        ? [...$stock, 'quantity' => 0]
                        : $stock,
                    $stocks,
                )
                : ($stocks ?? []),
        ]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $product = $this->route('product');

        return [
            'default_category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'name' => ['required', 'string', 'max:255'],
            'sku' => [
                'required',
                'string',
                'max:64',
                Rule::unique('products', 'sku')->ignore($product),
            ],
            'slug' => [
                'required',
                'string',
                'max:255',
                'alpha_dash:ascii',
                Rule::unique('products', 'slug')->ignore($product),
            ],
            'short_description' => ['nullable', 'string', 'max:500'],
            'description' => ['nullable', 'string', 'max:65535'],
            'is_promotion' => ['required', 'boolean'],
            'is_featured' => ['required', 'boolean'],
            'is_in_slider' => ['required', 'boolean'],
            'kept_images' => ['array'],
            'kept_images.*' => ['string', Rule::in($product instanceof Product ? ($product->images ?? []) : [])],
            'images' => ['array', $this->maxImagesRule()],
            'images.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'prices' => ['array'],
            'prices.*' => ['array'],
            'prices.*.currency_id' => ['required', 'integer', 'distinct', Rule::exists('currencies', 'id')->where('is_active', true)],
            'prices.*.tax_id' => ['required', 'integer', 'exists:taxes,id'],
            'prices.*.net' => ['required', 'integer', 'min:0', 'max:'.self::MAX_AMOUNT],
            'prices.*.gross' => ['required', 'integer', 'min:0', 'max:'.self::MAX_AMOUNT],
            'stocks' => ['array'],
            'stocks.*' => ['array'],
            'stocks.*.place_id' => ['required', 'integer', 'distinct', 'exists:places,id'],
            'stocks.*.quantity' => ['required', 'integer', 'min:0', 'max:'.self::MAX_QUANTITY],
        ];
    }

    /**
     * Get the "after" validation callables for the request.
     *
     * @return array<int, Closure(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $this->validatePriceAmounts($validator);
            },
        ];
    }

    /**
     * Get custom attributes for validator errors.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'default_category_id' => 'default category',
            'prices.*.currency_id' => 'currency',
            'prices.*.tax_id' => 'VAT rate',
            'prices.*.net' => 'net price',
            'prices.*.gross' => 'gross price',
            'stocks.*.place_id' => 'place',
            'stocks.*.quantity' => 'quantity',
        ];
    }

    /**
     * Build the product data from the validated input.
     */
    public function toData(): ProductData
    {
        /** @var list<string> $keptImages */
        $keptImages = array_values($this->array('kept_images'));

        /** @var list<UploadedFile> $newImages */
        $newImages = array_values($this->file('images', []));

        return new ProductData(
            defaultCategoryId: $this->filled('default_category_id') ? $this->integer('default_category_id') : null,
            name: $this->string('name')->toString(),
            sku: $this->string('sku')->toString(),
            slug: $this->string('slug')->toString(),
            shortDescription: $this->filled('short_description') ? $this->string('short_description')->toString() : null,
            description: $this->filled('description') ? $this->string('description')->toString() : null,
            isPromotion: $this->boolean('is_promotion'),
            isFeatured: $this->boolean('is_featured'),
            isInSlider: $this->boolean('is_in_slider'),
            keptImages: $keptImages,
            newImages: $newImages,
            prices: array_map(
                fn (array $price): ProductPriceData => new ProductPriceData(
                    currencyId: (int) $price['currency_id'],
                    taxId: (int) $price['tax_id'],
                    net: (int) $price['net'],
                    gross: (int) $price['gross'],
                ),
                array_values($this->array('prices')),
            ),
            stocks: array_map(
                fn (array $stock): ProductStockData => new ProductStockData(
                    placeId: (int) $stock['place_id'],
                    quantity: (int) $stock['quantity'],
                ),
                array_values($this->array('stocks')),
            ),
        );
    }

    /**
     * Limit kept and newly uploaded images together.
     */
    private function maxImagesRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            $total = count($this->array('kept_images')) + (is_array($value) ? count($value) : 0);

            if ($total > self::MAX_IMAGES) {
                $fail(__('A product may have at most :max images.', ['max' => self::MAX_IMAGES]));
            }
        };
    }

    /**
     * Make sure each net and gross pair matches its VAT rate. The pair is
     * accepted when either amount is the other one recalculated, so it does
     * not matter which of the two the user typed in.
     */
    private function validatePriceAmounts(Validator $validator): void
    {
        $prices = $this->array('prices');
        $taxRates = Tax::query()
            ->whereIn('id', array_filter(array_column($prices, 'tax_id'), is_numeric(...)))
            ->pluck('rate', 'id');

        foreach ($prices as $index => $price) {
            if ($validator->errors()->hasAny(["prices.{$index}.net", "prices.{$index}.gross", "prices.{$index}.tax_id"])) {
                continue;
            }

            $taxRate = $taxRates->get((int) $price['tax_id']);

            if ($taxRate === null) {
                continue;
            }

            $net = (int) $price['net'];
            $gross = (int) $price['gross'];

            $matches = ProductPrice::grossFromNet($net, $taxRate) === $gross
                || ProductPrice::netFromGross($gross, $taxRate) === $net;

            if (! $matches) {
                $validator->errors()->add(
                    "prices.{$index}.gross",
                    __('The gross price does not match the net price and the VAT rate.'),
                );
            }
        }
    }
}
