<?php

namespace App\Listeners;

use App\Enums\ListingStatus;
use App\Events\ListingWentLive;
use App\Models\Alert;
use App\Models\SavedSearch;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;
use Illuminate\Database\Eloquent\Collection;

/**
 * Creates one alert per user whose saved searches match a listing that has
 * just gone live. Queued, and dispatched only after the surrounding database
 * transaction commits, so the worker never sees a listing that was rolled back.
 */
class GenerateAlertsForListing implements ShouldQueueAfterCommit
{
    public function handle(ListingWentLive $event): void
    {
        $listing = $event->listing;

        // The job may run some time after the event; the listing could have
        // been withdrawn or sold in between.
        if ($listing->status !== ListingStatus::Live) {
            return;
        }

        SavedSearch::query()
            ->matchingListing($listing)
            ->get(['id', 'user_id'])
            ->groupBy('user_id')
            ->each(function (Collection $savedSearches, int $userId) use ($listing): void {
                // The unique index on user + listing means a listing that goes
                // live a second time reuses the alert rather than adding one.
                $alert = Alert::query()->firstOrCreate([
                    'user_id' => $userId,
                    'listing_id' => $listing->id,
                ]);

                $alert->savedSearches()->syncWithoutDetaching($savedSearches->modelKeys());
            });
    }
}
