<?php

namespace App\Http\Requests\Places;

use App\Data\PlaceData;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class SavePlaceRequest extends FormRequest
{
    /**
     * Normalize the input before validation: the "default" checkbox is
     * only present when checked.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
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
            'name' => ['required', 'string', 'max:255'],
            'address' => ['required', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:255'],
            'postal_code' => ['required', 'string', 'max:20'],
            'country' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'string', 'email', 'max:255'],
            'is_default' => ['boolean'],
        ];
    }

    /**
     * Build the place data from the validated input.
     */
    public function toData(): PlaceData
    {
        return new PlaceData(
            name: $this->string('name')->toString(),
            address: $this->string('address')->toString(),
            city: $this->string('city')->toString(),
            postalCode: $this->string('postal_code')->toString(),
            country: $this->string('country')->toString(),
            phone: $this->filled('phone') ? $this->string('phone')->toString() : null,
            email: $this->filled('email') ? $this->string('email')->toString() : null,
            isDefault: $this->boolean('is_default'),
        );
    }
}
