<?php

namespace App\Http\Requests\Shop;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SelectCurrencyRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request. Only active
     * currencies can be chosen.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'currency_id' => [
                'required',
                'integer',
                Rule::exists('currencies', 'id')->where('is_active', true),
            ],
        ];
    }

    /**
     * The id of the currency the buyer chose.
     */
    public function currencyId(): int
    {
        return $this->integer('currency_id');
    }
}
