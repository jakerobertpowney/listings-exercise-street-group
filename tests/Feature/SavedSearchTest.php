<?php

namespace Tests\Feature;

use App\Enums\PropertyType;
use App\Models\Branch;
use App\Models\SavedSearch;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class SavedSearchTest extends TestCase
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

    public function test_index_lists_the_users_saved_searches_newest_first(): void
    {
        $older = SavedSearch::factory()->for($this->demoUser)->create(['created_at' => now()->subDay()]);
        $newer = SavedSearch::factory()->for($this->demoUser)->create(['created_at' => now()]);

        $this->get('/saved-searches')
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('SavedSearches/Index')
                ->has('savedSearches', 2)
                ->where('savedSearches.0.id', $newer->id)
                ->where('savedSearches.1.id', $older->id)
            );
    }

    public function test_index_presents_each_criterion_of_a_saved_search(): void
    {
        SavedSearch::factory()->for($this->demoUser)->create([
            'property_type' => PropertyType::SemiDetached,
            'region' => 'Manchester',
            'min_bedrooms' => 3,
            'max_price' => 350_000,
        ]);

        $this->get('/saved-searches')
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('savedSearches.0.property_type', 'semi_detached')
                ->where('savedSearches.0.property_type_label', 'Semi-detached')
                ->where('savedSearches.0.region', 'Manchester')
                ->where('savedSearches.0.min_bedrooms', 3)
                ->where('savedSearches.0.max_price', 350_000)
            );
    }

    public function test_index_does_not_list_another_users_saved_searches(): void
    {
        SavedSearch::factory()->for(User::factory())->create();

        $this->get('/saved-searches')
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page->has('savedSearches', 0));
    }

    public function test_a_search_is_saved_for_the_current_user_with_unset_criteria_left_as_any(): void
    {
        Branch::factory()->create(['region' => 'Manchester']);

        $this->post('/saved-searches', [
            'region' => 'Manchester',
            'max_price' => '300000',
            'property_type' => '',
        ])->assertRedirect('/saved-searches');

        $this->assertDatabaseCount('saved_searches', 1);
        $this->assertDatabaseHas('saved_searches', [
            'user_id' => $this->demoUser->id,
            'region' => 'Manchester',
            'max_price' => 300_000,
            'property_type' => null,
            'min_bedrooms' => null,
        ]);
    }

    /**
     * A search without an area would match new listings everywhere, which is
     * exactly the flood of alerts Support asked us to avoid. Other filters do
     * not make up for a missing area.
     *
     * @param  array<string, string>  $payload
     */
    #[DataProvider('searchesWithoutAnArea')]
    public function test_a_search_without_an_area_is_rejected(array $payload): void
    {
        $this->post('/saved-searches', $payload)
            ->assertSessionHasErrors([
                'region' => 'Choose an area before saving a search.',
            ]);

        $this->assertDatabaseCount('saved_searches', 0);
    }

    /**
     * @return array<string, array{array<string, string>}>
     */
    public static function searchesWithoutAnArea(): array
    {
        return [
            'nothing sent' => [[]],
            'every filter blank' => [[
                'property_type' => '',
                'region' => '',
                'min_bedrooms' => '',
                'max_price' => '',
            ]],
            'other filters set but no area' => [[
                'property_type' => 'flat',
                'min_bedrooms' => '2',
                'max_price' => '300000',
            ]],
        ];
    }

    /**
     * @param  array<string, string>  $payload
     */
    #[DataProvider('invalidCriteria')]
    public function test_an_invalid_criterion_is_rejected(array $payload, string $field): void
    {
        Branch::factory()->create(['region' => 'Manchester']);

        $this->post('/saved-searches', $payload)->assertSessionHasErrors($field);

        $this->assertDatabaseCount('saved_searches', 0);
    }

    /**
     * @return array<string, array{array<string, string>, string}>
     */
    public static function invalidCriteria(): array
    {
        return [
            'unknown property type' => [['region' => 'Manchester', 'property_type' => 'castle'], 'property_type'],
            'area no branch covers' => [['region' => 'Atlantis'], 'region'],
            'zero bedrooms, which is the same as any' => [['region' => 'Manchester', 'min_bedrooms' => '0'], 'min_bedrooms'],
            'zero price, which nothing can match' => [['region' => 'Manchester', 'max_price' => '0'], 'max_price'],
        ];
    }

    public function test_a_user_can_delete_their_saved_search(): void
    {
        $savedSearch = SavedSearch::factory()->for($this->demoUser)->create();

        $this->delete("/saved-searches/{$savedSearch->id}")
            ->assertRedirect('/saved-searches');

        $this->assertModelMissing($savedSearch);
    }

    /**
     * A 404 rather than a 403, so the response does not confirm that another
     * user's saved search exists.
     */
    public function test_a_user_cannot_delete_another_users_saved_search(): void
    {
        $savedSearch = SavedSearch::factory()->for(User::factory())->create();

        $this->delete("/saved-searches/{$savedSearch->id}")->assertNotFound();

        $this->assertModelExists($savedSearch);
    }

    public function test_the_policy_only_lets_the_owner_delete_a_saved_search(): void
    {
        $savedSearch = SavedSearch::factory()->for($this->demoUser)->create();

        $this->assertTrue($this->demoUser->can('delete', $savedSearch));
        $this->assertFalse(User::factory()->create()->can('delete', $savedSearch));
    }
}
