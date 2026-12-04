<?php

namespace App\Http\Requests\Shop;

use App\Enums\PurchaseType;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SelectPurchaseTypeRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'type' => ['required', Rule::enum(PurchaseType::class)],
        ];
    }

    /**
     * The purchase type the buyer chose.
     */
    public function purchaseType(): PurchaseType
    {
        return $this->enum('type', PurchaseType::class) ?? PurchaseType::Private;
    }
}
