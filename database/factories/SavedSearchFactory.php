<?php

namespace Database\Factories;

use App\Models\SavedSearch;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SavedSearch>
 */
class SavedSearchFactory extends Factory
{
    protected $model = SavedSearch::class;

    /**
     * One criterion is set by default so the search is valid; tests state the
     * criteria they care about explicitly.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'property_type' => null,
            'region' => null,
            'min_bedrooms' => null,
            'max_price' => fake()->numberBetween(120, 950) * 1000,
        ];
    }
}
