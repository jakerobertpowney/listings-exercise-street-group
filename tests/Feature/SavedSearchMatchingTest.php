<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Listing;
use App\Models\SavedSearch;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * "Match" is defined in two places, one per direction: the listings index
 * turns criteria into listings, and SavedSearch::matchingListing() turns a
 * listing into saved searches. These tests hold the two together, so a change
 * to one that is not made to the other fails here.
 *
 * Every case uses the same listing: a 3 bedroom flat in Manchester at £300,000.
 */
class SavedSearchMatchingTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @param  array<string, string|int>  $criteria
     */
    #[DataProvider('criteria')]
    public function test_a_saved_search_matches_a_listing_exactly_when_the_index_would_return_it(
        array $criteria,
        bool $matches,
    ): void {
        $listing = Listing::factory()
            ->live()
            ->for(Branch::factory()->create(['region' => 'Manchester']))
            ->create(['property_type' => 'flat', 'bedrooms' => 3, 'price' => 300_000]);

        $savedSearch = SavedSearch::factory()->create(['max_price' => null, ...$criteria]);

        $this->get('/?'.http_build_query($criteria))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page->has('listings.data', $matches ? 1 : 0));

        $this->assertSame(
            $matches ? [$savedSearch->id] : [],
            SavedSearch::query()->matchingListing($listing)->get()->modelKeys(),
        );
    }

    /**
     * @return array<string, array{array<string, string|int>, bool}>
     */
    public static function criteria(): array
    {
        return [
            'same property type' => [['property_type' => 'flat'], true],
            'different property type' => [['property_type' => 'detached'], false],
            'same region' => [['region' => 'Manchester'], true],
            'different region' => [['region' => 'Leeds'], false],
            'fewer bedrooms wanted than the listing has' => [['min_bedrooms' => 2], true],
            'exactly the bedrooms wanted' => [['min_bedrooms' => 3], true],
            'more bedrooms wanted than the listing has' => [['min_bedrooms' => 4], false],
            'priced under the maximum' => [['max_price' => 350_000], true],
            'priced exactly at the maximum' => [['max_price' => 300_000], true],
            'priced over the maximum' => [['max_price' => 299_999], false],
            'every criterion satisfied' => [[
                'property_type' => 'flat',
                'region' => 'Manchester',
                'min_bedrooms' => 3,
                'max_price' => 300_000,
            ], true],
            'one criterion of several not satisfied' => [[
                'property_type' => 'flat',
                'region' => 'Manchester',
                'min_bedrooms' => 3,
                'max_price' => 250_000,
            ], false],
        ];
    }
}
