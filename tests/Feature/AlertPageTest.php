<?php

namespace Tests\Feature;

use App\Enums\ListingStatus;
use App\Models\Alert;
use App\Models\Branch;
use App\Models\Listing;
use App\Models\SavedSearch;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AlertPageTest extends TestCase
{
    use RefreshDatabase;

    /**
     * The auth stub resolves every request as the first user in the database,
     * so the user created here is the one making the requests in each test.
     */
    private User $demoUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->demoUser = User::factory()->create();
    }

    public function test_index_lists_the_users_alerts_newest_first(): void
    {
        $older = Alert::factory()->for($this->demoUser)->create(['created_at' => now()->subDay()]);
        $newer = Alert::factory()->for($this->demoUser)->create(['created_at' => now()]);

        $this->get('/alerts')
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Alerts/Index')
                ->has('alerts.data', 2)
                ->where('alerts.data.0.id', $newer->id)
                ->where('alerts.data.1.id', $older->id)
            );
    }

    public function test_an_alert_shows_its_listing_and_the_saved_searches_it_matched(): void
    {
        $savedSearch = SavedSearch::factory()->for($this->demoUser)->create([
            'region' => 'Manchester',
            'max_price' => 300_000,
        ]);
        $listing = Listing::factory()
            ->live()
            ->for(Branch::factory()->create(['region' => 'Manchester']))
            ->create(['price' => 250_000]);

        $this->get('/alerts')
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->has('alerts.data', 1)
                ->where('alerts.data.0.listing.id', $listing->id)
                ->where('alerts.data.0.listing.price', 250_000)
                ->where('alerts.data.0.listing.branch.id', $listing->branch_id)
                ->has('alerts.data.0.saved_searches', 1)
                ->where('alerts.data.0.saved_searches.0.id', $savedSearch->id)
                ->where('alerts.data.0.saved_searches.0.max_price', 300_000)
            );
    }

    /**
     * Nothing links another user's saved search to an alert today. If something
     * ever did, the page must still not reveal that user's criteria.
     */
    public function test_an_alert_never_shows_another_users_saved_search(): void
    {
        $alert = Alert::factory()->for($this->demoUser)->create();
        $alert->savedSearches()->attach(SavedSearch::factory()->for(User::factory())->create());

        $this->get('/alerts')
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->has('alerts.data', 1)
                ->has('alerts.data.0.saved_searches', 0)
            );
    }

    public function test_index_does_not_list_another_users_alerts(): void
    {
        Alert::factory()->for(User::factory())->create();

        $this->get('/alerts')
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page->has('alerts.data', 0));
    }

    /**
     * The rest of the site only exposes live listings, so an alert must not be
     * a way to see one that has since been withdrawn, gone under offer or sold.
     */
    #[DataProvider('nonLiveStatuses')]
    public function test_an_alert_is_hidden_once_its_listing_is_no_longer_live(ListingStatus $status): void
    {
        $alert = Alert::factory()->for($this->demoUser)->create();

        $alert->listing->update(['status' => $status]);

        $this->get('/alerts')
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page->has('alerts.data', 0));
    }

    /**
     * @return array<string, array{ListingStatus}>
     */
    public static function nonLiveStatuses(): array
    {
        return [
            'draft' => [ListingStatus::Draft],
            'under offer' => [ListingStatus::UnderOffer],
            'sold' => [ListingStatus::Sold],
        ];
    }

    public function test_index_paginates_deterministically_when_alerts_share_a_timestamp(): void
    {
        Alert::factory(20)->for($this->demoUser)->create(['created_at' => now()]);

        $ids = fn (string $url) => collect(
            $this->get($url)->viewData('page')['props']['alerts']['data']
        )->pluck('id')->all();

        $first = $ids('/alerts?page=1');
        $second = $ids('/alerts?page=2');

        $this->assertCount(15, $first);
        $this->assertCount(20, array_unique([...$first, ...$second]));
    }
}
