<?php

namespace App\Http\Requests\Shop;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class SearchProductsRequest extends FormRequest
{
    /**
     * The longest phrase the search looks for; anything longer is cut.
     */
    public const int MAX_LENGTH = 100;

    /**
     * Normalize the phrase before validation. People paste it from
     * anywhere, so every run of whitespace becomes one space and a leading
     * "SKU" label ("SKU: TZV-78438", "sku#TZV-78438", "Nr SKU TZV-78438")
     * is dropped, leaving only the number to look for.
     */
    protected function prepareForValidation(): void
    {
        $phrase = $this->query('q');

        if (! is_string($phrase)) {
            $this->merge(['q' => '']);

            return;
        }

        $phrase = trim((string) preg_replace('/\s+/u', ' ', $phrase));
        $phrase = (string) preg_replace('/^(?:nr\.?\s*)?sku\b\s*[:#.\-–]?\s*/iu', '', $phrase);

        $this->merge(['q' => mb_substr($phrase, 0, self::MAX_LENGTH)]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:'.self::MAX_LENGTH],
        ];
    }

    /**
     * The normalized phrase to search for; empty when there is none.
     */
    public function phrase(): string
    {
        return $this->string('q')->toString();
    }
}
