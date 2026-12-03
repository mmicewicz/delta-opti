<?php

namespace App\Http\Requests\PaymentMethods;

use App\Data\PaymentMethodData;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SavePaymentMethodRequest extends FormRequest
{
    /**
     * Normalize the input before validation: the "active" checkbox is only present when checked.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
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
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('payment_methods', 'name')->ignore($this->route('paymentMethod')),
            ],
            'logo_url' => ['required', 'string', 'url:http,https', 'max:2048'],
            'is_active' => ['required', 'boolean'],
        ];
    }

    /**
     * Build the payment method data from the validated input.
     */
    public function toData(): PaymentMethodData
    {
        return new PaymentMethodData(
            name: $this->string('name')->toString(),
            logoUrl: $this->string('logo_url')->toString(),
            isActive: $this->boolean('is_active'),
        );
    }
}
