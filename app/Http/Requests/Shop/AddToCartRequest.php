<?php

namespace App\Http\Requests\Shop;

use App\Models\Product;
use App\Queries\Currencies\FindShopCurrency;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AddToCartRequest extends FormRequest
{
    /**
     * The currency the buyer sees prices in, resolved once per request.
     *
     * @var array{id: int, code: string, name: string, symbol: string}|null
     */
    private ?array $shopCurrency = null;

    /**
     * Get the validation rules that apply to the request. A product can
     * only be bought in a currency it has a price set in; prices are never
     * converted. Whether enough units are free is checked by
     * AddProductToCart, under a lock on the product, as a check made here
     * could be outrun by another buyer.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'product_id' => ['required', 'integer', Rule::exists('product_prices', 'product_id')->where('currency_id', $this->shopCurrency()['id'] ?? 0)],
            'quantity' => ['required', 'integer', 'min:1', 'max:999'],
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'product_id.exists' => __('This product is not available in :currency.', ['currency' => $this->shopCurrency()['code'] ?? '']),
        ];
    }

    /**
     * Get the validated product to add.
     */
    public function product(): Product
    {
        return Product::query()->findOrFail($this->integer('product_id'));
    }

    /**
     * Get the currency the buyer sees prices in.
     *
     * @return array{id: int, code: string, name: string, symbol: string}|null
     */
    public function shopCurrency(): ?array
    {
        return $this->shopCurrency ??= app(FindShopCurrency::class)->handle($this->session());
    }
}
