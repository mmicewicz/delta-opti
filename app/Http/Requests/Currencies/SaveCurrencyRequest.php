<?php

namespace App\Http\Requests\Currencies;

use App\Data\CurrencyData;
use App\Models\Currency;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class SaveCurrencyRequest extends FormRequest
{
    /**
     * Normalize the input before validation: ISO 4217 codes are uppercase
     * and the "active" and "default" checkboxes are only present when checked.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'code' => is_string($this->input('code')) ? Str::upper(trim($this->input('code'))) : $this->input('code'),
            'is_active' => $this->boolean('is_active'),
            'is_default' => $this->boolean('is_default'),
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
            'is_active' => ['required', 'boolean', 'accepted_if:is_default,true'],
            'is_default' => ['required', 'boolean', $this->keepsDefaultCurrencyRule()],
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
            'is_active.accepted_if' => __('The default currency must be active.'),
        ];
    }

    /**
     * There is always one default currency: it stops being the default
     * only when another currency is made the default one.
     */
    private function keepsDefaultCurrencyRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            $currency = $this->route('currency');

            if ($currency instanceof Currency && $currency->is_default && ! $value) {
                $fail(__('Make another currency the default one instead.'));
            }
        };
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
            isDefault: $this->boolean('is_default'),
        );
    }
}
