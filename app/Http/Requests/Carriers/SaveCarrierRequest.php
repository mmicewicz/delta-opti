<?php

namespace App\Http\Requests\Carriers;

use App\Data\CarrierData;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveCarrierRequest extends FormRequest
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
                Rule::unique('carriers', 'name')->ignore($this->route('carrier')),
            ],
            'logo_url' => ['required', 'string', 'url:http,https', 'max:2048'],
            'is_active' => ['required', 'boolean'],
        ];
    }

    /**
     * Build the carrier data from the validated input.
     */
    public function toData(): CarrierData
    {
        return new CarrierData(
            name: $this->string('name')->toString(),
            logoUrl: $this->string('logo_url')->toString(),
            isActive: $this->boolean('is_active'),
        );
    }
}
