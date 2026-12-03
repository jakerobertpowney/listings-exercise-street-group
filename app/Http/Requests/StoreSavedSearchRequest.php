<?php

namespace App\Http\Requests;

use App\Enums\PropertyType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;

class StoreSavedSearchRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * An area is required: a search without one would match new listings
     * everywhere and alert the user about far more than they asked for. The
     * other criteria are optional and narrow the search further.
     *
     * The criteria otherwise mirror ListingIndexRequest, with two differences:
     * the area must be one a branch actually covers, and the numeric criteria
     * start at 1 because a zero would either match everything or nothing.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'region' => ['required', 'string', 'max:100', Rule::exists('branches', 'region')],
            'property_type' => ['nullable', new Enum(PropertyType::class)],
            'min_bedrooms' => ['nullable', 'integer', 'min:1', 'max:20'],
            'max_price' => ['nullable', 'integer', 'min:1'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'region.required' => 'Choose an area before saving a search.',
        ];
    }
}
