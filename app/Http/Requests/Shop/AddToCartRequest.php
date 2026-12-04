<?php

namespace App\Http\Requests\Shop;

use App\Models\Product;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AddToCartRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request. A product is for
     * sale when it has a price in at least one currency; the other
     * currencies are converted at the NBP rate. Whether enough units are
     * free is checked by AddProductToCart, under a lock on the product, as
     * a check made here could be outrun by another buyer.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'product_id' => ['required', 'integer', Rule::exists('product_prices', 'product_id')],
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
            'product_id.exists' => __('This product is not for sale.'),
        ];
    }

    /**
     * Get the validated product to add.
     */
    public function product(): Product
    {
        return Product::query()->findOrFail($this->integer('product_id'));
    }
}
