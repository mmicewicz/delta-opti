<?php

namespace App\Http\Requests\Categories;

use App\Data\CategoryData;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class SaveCategoryRequest extends FormRequest
{
    /**
     * Normalize the input before validation: an empty slug is built from the
     * name and the "active" checkbox is only present when checked.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'slug' => $this->filled('slug') ? $this->input('slug') : Str::slug($this->string('name')->toString()),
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
        $category = $this->route('category');

        return [
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('categories', 'name')->ignore($category),
            ],
            'slug' => [
                'required',
                'string',
                'max:255',
                'alpha_dash:ascii',
                Rule::unique('categories', 'slug')->ignore($category),
            ],
            'is_active' => ['required', 'boolean'],
        ];
    }

    /**
     * Build the category data from the validated input.
     */
    public function toData(): CategoryData
    {
        return new CategoryData(
            name: $this->string('name')->toString(),
            slug: $this->string('slug')->toString(),
            isActive: $this->boolean('is_active'),
        );
    }
}
