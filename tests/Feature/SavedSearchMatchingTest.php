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

        $savedSearch = SavedSearch::factory()->create($criteria);

        $this->get('/?'.http_build_query($criteria))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page->has('listings.data', $matches ? 1 : 0));

        $this->assertSame(
            $matches ? [$savedSearch->id] : [],
            SavedSearch::query()->matchingListing($listing)->get()->modelKeys(),
        );
    }

    /**
     * Every case has an area, because both a saved search and a filtered index
     * request require one.
     *
     * @return array<string, array{array<string, string|int>, bool}>
     */
    public static function criteria(): array
    {
        $manchester = ['region' => 'Manchester'];

        return [
            'same area' => [$manchester, true],
            'different area' => [['region' => 'Leeds'], false],
            'same property type' => [[...$manchester, 'property_type' => 'flat'], true],
            'different property type' => [[...$manchester, 'property_type' => 'detached'], false],
            'fewer bedrooms wanted than the listing has' => [[...$manchester, 'min_bedrooms' => 2], true],
            'exactly the bedrooms wanted' => [[...$manchester, 'min_bedrooms' => 3], true],
            'more bedrooms wanted than the listing has' => [[...$manchester, 'min_bedrooms' => 4], false],
            'priced under the maximum' => [[...$manchester, 'max_price' => 350_000], true],
            'priced exactly at the maximum' => [[...$manchester, 'max_price' => 300_000], true],
            'priced over the maximum' => [[...$manchester, 'max_price' => 299_999], false],
            'every criterion satisfied' => [[
                ...$manchester,
                'property_type' => 'flat',
                'min_bedrooms' => 3,
                'max_price' => 300_000,
            ], true],
            'one criterion of several not satisfied' => [[
                ...$manchester,
                'property_type' => 'flat',
                'min_bedrooms' => 3,
                'max_price' => 250_000,
            ], false],
            'right criteria in the wrong area' => [[
                'region' => 'Leeds',
                'property_type' => 'flat',
                'min_bedrooms' => 3,
                'max_price' => 300_000,
            ], false],
        ];
    }

    /**
     * The request has required an area since the rule came in, but rows saved
     * before it can have none. They are left in place and simply never match,
     * just as the index refuses a filter with no area.
     */
    public function test_a_saved_search_with_no_area_never_matches(): void
    {
        $listing = Listing::factory()->live()->create(['price' => 300_000]);
        SavedSearch::factory()->create(['region' => null, 'max_price' => 350_000]);

        $this->assertFalse(SavedSearch::query()->matchingListing($listing)->exists());
    }
}
