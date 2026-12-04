<?php

namespace App\Http\Requests\Shop;

use App\Models\Product;
use App\Models\ProductStock;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UpdateCartItemRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'quantity' => ['required', 'integer', 'min:1', 'max:999'],
        ];
    }

    /**
     * Get the checks that run after the rules: the cart cannot hold more
     * units of a product than all places have in stock together.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                /** @var Product $product */
                $product = $this->route('product');
                $inStock = (int) ProductStock::query()->where('product_id', $product->id)->sum('quantity');

                if ($this->integer('quantity') > $inStock) {
                    $validator->errors()->add('quantity', __('Only :count units of this product are in stock.', ['count' => $inStock]));
                }
            },
        ];
    }
}
