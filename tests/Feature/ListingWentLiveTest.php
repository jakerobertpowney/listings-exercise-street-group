<?php

namespace Tests\Feature;

use App\Enums\ListingStatus;
use App\Events\ListingWentLive;
use App\Models\Listing;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * When the ListingWentLive event fires. What happens in response to it is
 * covered by AlertGenerationTest.
 */
class ListingWentLiveTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_is_dispatched_when_a_listing_is_created_live(): void
    {
        Event::fake([ListingWentLive::class]);

        $listing = Listing::factory()->live()->create();

        Event::assertDispatchedTimes(ListingWentLive::class, 1);
        Event::assertDispatched(
            ListingWentLive::class,
            fn (ListingWentLive $event) => $event->listing->is($listing),
        );
    }

    #[DataProvider('nonLiveStates')]
    public function test_it_is_not_dispatched_when_a_listing_is_created_in_another_status(string $state): void
    {
        Event::fake([ListingWentLive::class]);

        Listing::factory()->{$state}()->create();

        Event::assertNotDispatched(ListingWentLive::class);
    }

    /**
     * Under offer to live is a sale falling through: the listing is back on
     * the market, so it counts as going live.
     */
    #[DataProvider('nonLiveStates')]
    public function test_it_is_dispatched_when_a_listings_status_changes_to_live(string $state): void
    {
        $listing = Listing::factory()->{$state}()->create();
        Event::fake([ListingWentLive::class]);

        $listing->update(['status' => ListingStatus::Live, 'listed_at' => now()]);

        Event::assertDispatchedTimes(ListingWentLive::class, 1);
        Event::assertDispatched(
            ListingWentLive::class,
            fn (ListingWentLive $event) => $event->listing->is($listing),
        );
    }

    /**
     * @return array<string, array{string}>
     */
    public static function nonLiveStates(): array
    {
        return [
            'draft' => ['draft'],
            'under offer' => ['underOffer'],
            'sold' => ['sold'],
        ];
    }

    public function test_it_is_not_dispatched_when_a_live_listing_is_edited_without_a_status_change(): void
    {
        $listing = Listing::factory()->live()->create(['price' => 300_000]);
        Event::fake([ListingWentLive::class]);

        $listing->update(['price' => 275_000]);

        Event::assertNotDispatched(ListingWentLive::class);
    }

    public function test_it_is_not_dispatched_when_a_live_listing_is_sold(): void
    {
        $listing = Listing::factory()->live()->create();
        Event::fake([ListingWentLive::class]);

        $listing->update(['status' => ListingStatus::Sold]);

        Event::assertNotDispatched(ListingWentLive::class);
    }
}
