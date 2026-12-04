<?php

namespace App\Http\Requests;

use App\Data\SortData;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class ListingRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request: the optional
     * search phrase and sorting of a paginated admin listing.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:255'],
            'sort' => ['nullable', 'string', 'max:64'],
            'direction' => ['nullable', 'string'],
        ];
    }

    /**
     * The trimmed search phrase; empty when there is none.
     */
    public function search(): string
    {
        return $this->string('search')->trim()->toString();
    }

    /**
     * The sorting the listing was asked for.
     */
    public function sorting(): SortData
    {
        return SortData::fromRequest($this);
    }
}
