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
     * Only the area is set by default, as it is the one required criterion;
     * tests state the area and any other criteria they care about explicitly.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'region' => fake()->city(),
            'property_type' => null,
            'min_bedrooms' => null,
            'max_price' => null,
        ];
    }
}
