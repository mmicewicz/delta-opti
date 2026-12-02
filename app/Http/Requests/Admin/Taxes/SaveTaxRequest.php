<?php

namespace App\Http\Requests\Admin\Taxes;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveTaxRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'rate' => [
                'required',
                'integer',
                'min:0',
                'max:100',
                Rule::unique('taxes', 'rate')->ignore($this->route('tax')),
            ],
        ];
    }
}
