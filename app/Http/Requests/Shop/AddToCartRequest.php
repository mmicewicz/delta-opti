<?php

namespace App\Http\Requests\Shop;

use App\Queries\Currencies\FindShopCurrency;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AddToCartRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request. A product can
     * only go to the cart when it has a price in the buyer's currency.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(FindShopCurrency $findShopCurrency): array
    {
        $currencyId = $findShopCurrency->handle($this->session())['id'] ?? null;

        return [
            'product_id' => [
                'required',
                'integer',
                Rule::exists('product_prices', 'product_id')->where('currency_id', $currencyId),
            ],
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
            'product_id.exists' => __('This product cannot be bought in the selected currency.'),
        ];
    }
}
