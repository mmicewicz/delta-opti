<?php

namespace App\Http\Requests\Shop;

use App\Models\CartItem;
use App\Models\ProductStock;
use App\Queries\Currencies\FindShopCurrency;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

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

                $available = $this->unitsAvailableToAdd($this->integer('product_id'));

                if ($this->integer('quantity') > $available) {
                    $validator->errors()->add('quantity', $available === 0
                        ? __('There are no more units of this product in stock.')
                        : __('Only :count more units of this product are in stock.', ['count' => $available]));
                }
            },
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

    /**
     * Count the units of the product in stock that are not in the buyer's
     * cart yet.
     */
    private function unitsAvailableToAdd(int $productId): int
    {
        $inStock = (int) ProductStock::query()->where('product_id', $productId)->sum('quantity');

        $inCart = (int) CartItem::query()
            ->where('product_id', $productId)
            ->whereHas('cart', fn (Builder $query) => $query->where('session_id', $this->session()->getId()))
            ->value('quantity');

        return max(0, $inStock - $inCart);
    }
}
