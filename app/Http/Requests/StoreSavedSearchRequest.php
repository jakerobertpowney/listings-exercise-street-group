<?php

namespace App\Http\Requests;

use App\Enums\PropertyType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;
use Illuminate\Validation\Validator;

class StoreSavedSearchRequest extends FormRequest
{
    /**
     * The criteria a saved search is made of, in the order the filter form
     * shows them.
     *
     * @var list<string>
     */
    private const array CRITERIA = ['property_type', 'region', 'min_bedrooms', 'max_price'];

    public function authorize(): bool
    {
        return true;
    }

    /**
     * The criteria mirror ListingIndexRequest, with two differences: a region
     * must be one a branch actually covers, and the numeric criteria start at 1
     * because a zero would either match everything or nothing.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'property_type' => ['nullable', new Enum(PropertyType::class)],
            'region' => ['nullable', 'string', 'max:100', Rule::exists('branches', 'region')],
            'min_bedrooms' => ['nullable', 'integer', 'min:1', 'max:20'],
            'max_price' => ['nullable', 'integer', 'min:1'],
        ];
    }

    /**
     * A search with every criterion left as "any" would match every new
     * listing and alert the user about all of them, so it is refused.
     *
     * @return list<callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                if (! $this->anyFilled(self::CRITERIA)) {
                    $validator->errors()->add(
                        'criteria',
                        'Choose at least one filter before saving a search.',
                    );
                }
            },
        ];
    }
}
