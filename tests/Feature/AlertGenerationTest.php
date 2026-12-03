<?php

namespace Tests\Feature;

use App\Enums\ListingStatus;
use App\Events\ListingWentLive;
use App\Listeners\GenerateAlertsForListing;
use App\Models\Alert;
use App\Models\Branch;
use App\Models\Listing;
use App\Models\SavedSearch;
use App\Models\User;
use Illuminate\Events\CallQueuedListener;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

/**
 * What happens when a listing goes live. The queue runs synchronously in
 * tests, so creating a live listing runs the whole path: observer, event,
 * queued listener.
 *
 * Which criteria match which listings is covered by SavedSearchMatchingTest,
 * so every saved search and listing here is in the same area, Manchester, and
 * the tests vary price alone where they need a match or a miss.
 */
class AlertGenerationTest extends TestCase
{
    use RefreshDatabase;

    private Branch $manchester;

    protected function setUp(): void
    {
        parent::setUp();

        $this->manchester = Branch::factory()->create(['region' => 'Manchester']);
    }

    public function test_a_user_is_alerted_when_a_listing_matching_their_saved_search_goes_live(): void
    {
        $savedSearch = SavedSearch::factory()->create(['region' => 'Manchester', 'max_price' => 300_000]);

        $listing = Listing::factory()->live()->for($this->manchester)->create(['price' => 250_000]);

        $this->assertDatabaseCount('alerts', 1);
        $alert = Alert::query()->sole();
        $this->assertSame($savedSearch->user_id, $alert->user_id);
        $this->assertSame($listing->id, $alert->listing_id);
        $this->assertSame([$savedSearch->id], $alert->savedSearches->modelKeys());
    }

    public function test_a_draft_listing_that_is_published_alerts_matching_saved_searches(): void
    {
        SavedSearch::factory()->create(['region' => 'Manchester', 'max_price' => 300_000]);
        $listing = Listing::factory()->draft()->for($this->manchester)->create(['price' => 250_000]);
        $this->assertDatabaseCount('alerts', 0);

        $listing->update(['status' => ListingStatus::Live, 'listed_at' => now()]);

        $this->assertDatabaseHas('alerts', ['listing_id' => $listing->id]);
    }

    public function test_no_alert_is_created_for_a_saved_search_the_listing_does_not_match(): void
    {
        SavedSearch::factory()->create(['region' => 'Manchester', 'max_price' => 300_000]);

        Listing::factory()->live()->for($this->manchester)->create(['price' => 350_000]);

        $this->assertDatabaseCount('alerts', 0);
    }

    /**
     * Support asked us not to spam people: one property, one alert, however
     * many of the user's searches it matches.
     */
    public function test_a_listing_matching_two_of_a_users_saved_searches_creates_one_alert(): void
    {
        $user = User::factory()->create();
        $byPrice = SavedSearch::factory()->for($user)->create(['region' => 'Manchester', 'max_price' => 300_000]);
        $byBedrooms = SavedSearch::factory()->for($user)->create(['region' => 'Manchester', 'min_bedrooms' => 2]);

        Listing::factory()->live()->for($this->manchester)->create(['price' => 250_000, 'bedrooms' => 3]);

        $this->assertDatabaseCount('alerts', 1);
        $this->assertEqualsCanonicalizing(
            [$byPrice->id, $byBedrooms->id],
            Alert::query()->sole()->savedSearches->modelKeys(),
        );
    }

    public function test_each_user_gets_their_own_alert_linked_only_to_their_own_saved_search(): void
    {
        $first = SavedSearch::factory()->create(['region' => 'Manchester', 'max_price' => 300_000]);
        $second = SavedSearch::factory()->create(['region' => 'Manchester', 'max_price' => 300_000]);

        Listing::factory()->live()->for($this->manchester)->create(['price' => 250_000]);

        $this->assertDatabaseCount('alerts', 2);
        $this->assertSame(
            [$first->id],
            Alert::query()->whereBelongsTo($first->user)->sole()->savedSearches->modelKeys(),
        );
        $this->assertSame(
            [$second->id],
            Alert::query()->whereBelongsTo($second->user)->sole()->savedSearches->modelKeys(),
        );
    }

    /**
     * No backfill: the user has just seen the current results on the listings
     * page, so saving a search does not replay them as alerts.
     */
    public function test_a_search_saved_after_a_listing_went_live_gets_no_alert_for_it(): void
    {
        Listing::factory()->live()->for($this->manchester)->create(['price' => 250_000]);

        SavedSearch::factory()->create(['region' => 'Manchester', 'max_price' => 300_000]);

        $this->assertDatabaseCount('alerts', 0);
    }

    public function test_a_listing_that_goes_live_a_second_time_does_not_alert_the_user_again(): void
    {
        SavedSearch::factory()->create(['region' => 'Manchester', 'max_price' => 300_000]);
        $listing = Listing::factory()->live()->for($this->manchester)->create(['price' => 250_000]);

        $listing->update(['status' => ListingStatus::UnderOffer]);
        $listing->update(['status' => ListingStatus::Live]);

        $this->assertDatabaseCount('alerts', 1);
    }

    /**
     * On a real queue the job can run some time after the event, by which
     * point the listing may have been withdrawn or sold.
     */
    public function test_no_alert_is_created_if_the_listing_is_no_longer_live_when_the_listener_runs(): void
    {
        SavedSearch::factory()->create(['region' => 'Manchester', 'max_price' => 300_000]);
        $listing = Listing::factory()->sold()->for($this->manchester)->create(['price' => 250_000]);

        (new GenerateAlertsForListing)->handle(new ListingWentLive($listing));

        $this->assertDatabaseCount('alerts', 0);
    }

    public function test_alerts_are_generated_on_the_queue_rather_than_during_the_request(): void
    {
        Queue::fake();
        SavedSearch::factory()->create(['region' => 'Manchester', 'max_price' => 300_000]);

        Listing::factory()->live()->for($this->manchester)->create(['price' => 250_000]);

        Queue::assertPushed(
            CallQueuedListener::class,
            fn (CallQueuedListener $job) => $job->class === GenerateAlertsForListing::class,
        );
        $this->assertDatabaseCount('alerts', 0);
    }

    public function test_deleting_a_saved_search_keeps_the_alerts_it_produced(): void
    {
        $savedSearch = SavedSearch::factory()->create(['region' => 'Manchester', 'max_price' => 300_000]);
        Listing::factory()->live()->for($this->manchester)->create(['price' => 250_000]);
        $alert = Alert::query()->sole();

        $this->delete("/saved-searches/{$savedSearch->id}")->assertRedirect('/saved-searches');

        $this->assertModelMissing($savedSearch);
        $this->assertModelExists($alert);
        $this->assertDatabaseCount('alert_saved_search', 0);
    }
}
