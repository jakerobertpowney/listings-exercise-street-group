<?php

namespace App\Events;

use App\Models\Listing;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * A listing has come onto the market: it was either created live, or its
 * status changed to live.
 */
class ListingWentLive
{
    use Dispatchable, SerializesModels;

    public function __construct(public Listing $listing) {}
}
