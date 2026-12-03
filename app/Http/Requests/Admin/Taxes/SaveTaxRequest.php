<?php

namespace App\Http\Requests\Admin\Taxes;

use App\Data\TaxData;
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

    /**
     * Build the tax data from the validated input.
     */
    public function toData(): TaxData
    {
        return new TaxData(
            name: $this->string('name')->toString(),
            rate: $this->integer('rate'),
        );
    }
}
