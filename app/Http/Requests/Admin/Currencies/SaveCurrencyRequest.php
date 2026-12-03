<?php

namespace App\Http\Requests\Admin\Currencies;

use App\Data\CurrencyData;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class SaveCurrencyRequest extends FormRequest
{
    /**
     * Normalize the input before validation: ISO 4217 codes are uppercase
     * and the "active" checkbox is only present when checked.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'code' => is_string($this->input('code')) ? Str::upper(trim($this->input('code'))) : $this->input('code'),
            'is_active' => $this->boolean('is_active'),
        ]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'code' => [
                'required',
                'string',
                'size:3',
                'alpha:ascii',
                Rule::unique('currencies', 'code')->ignore($this->route('currency')),
            ],
            'name' => ['required', 'string', 'max:255'],
            'symbol' => ['required', 'string', 'max:10'],
            'is_active' => ['required', 'boolean'],
        ];
    }

    /**
     * Build the currency data from the validated input.
     */
    public function toData(): CurrencyData
    {
        return new CurrencyData(
            code: $this->string('code')->toString(),
            name: $this->string('name')->toString(),
            symbol: $this->string('symbol')->toString(),
            isActive: $this->boolean('is_active'),
        );
    }
}
