<?php

namespace App\Http\Controllers;

use App\Enums\ListingStatus;
use App\Http\Resources\AlertResource;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AlertController extends Controller
{
    /**
     * List the current user's alerts, newest first.
     *
     * An alert is hidden once its listing is no longer live, in line with the
     * rest of the site only exposing live listings. The alert itself is kept,
     * so it reappears if the listing comes back onto the market.
     */
    public function index(Request $request): Response
    {
        $alerts = $request->user()
            ->alerts()
            ->whereHas('listing', fn (Builder $listingQuery) => $listingQuery->where('status', ListingStatus::Live))
            ->with([
                'listing.branch',
                // Only the listener links saved searches to alerts, and it keeps
                // them per user. This makes the page safe even if that changes.
                'savedSearches' => fn (Relation $savedSearches) => $savedSearches->whereBelongsTo($request->user()),
            ])
            ->latest()
            ->orderByDesc('id')
            ->paginate(15);

        return Inertia::render('Alerts/Index', [
            'alerts' => AlertResource::collection($alerts),
        ]);
    }
}
