<?php

namespace App\Observers;

use App\Enums\ListingStatus;
use App\Events\ListingWentLive;
use App\Models\Listing;

/**
 * Nothing in the application publishes a listing through a single code path,
 * so "went live" is detected on the model itself and announced as an event.
 */
class ListingObserver
{
    public function created(Listing $listing): void
    {
        if ($listing->status === ListingStatus::Live) {
            ListingWentLive::dispatch($listing);
        }
    }

    /**
     * Only a change *to* live counts. Other edits to a live listing, such as a
     * price change, and changes away from live do not.
     */
    public function updated(Listing $listing): void
    {
        if ($listing->wasChanged('status') && $listing->status === ListingStatus::Live) {
            ListingWentLive::dispatch($listing);
        }
    }
}
