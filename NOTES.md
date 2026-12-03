# Notes

## GitHub repository pull request

https://github.com/jakerobertpowney/listings-exercise-street-group/pull/1

## Overview of steps taken

1. Install `composer require laravel/boost --dev`.
2. Write project rules inside `.ai/rules` based on the project's already existing comments and architecture decisions.
3. Write scope alongside Claude to create a comprehensive `saved-search-alerts-brief.md` providing the goal, context, constraints and acceptance criteria. Scope is broken down into phases, allowing for a manual review of the output before continuing.
4. Reviewed the tests and checked the saved search and alert flows in the browser.

## Design decisions

1. Alerts run using an observer on the `Listing` model monitoring for when the status changes to 'Live'. If true, I utilise Events/Listeners, which dispatches a task on the queue so we're not awaiting a response on the request.
2. A saved search must have an area, and a listing matches only if it meets every saved filter, the same result the listings page gives, enforced by `SavedSearchMatchingTest`.
3. I purposefully skipped the backfill option. Users would have already seen these listings through the original search.
4. A listing alerts a user once; if it goes live again, the alert is reused (unique constraint on user + listing). The trade-off is no re-alert on a relist, which could be a preference.
5. An alert is hidden once its listing is no longer live (draft, under offer or sold), in line with the rest of the site only showing live listings. It is hidden at query time, not deleted, so it reappears if the listing goes live again.
6. I made one change to existing behaviour: an area is now required. A saved search must have one, and the listings page returns an error if a search is attempted without one. The unfiltered page still loads as before.
   - **Why:** area is the filter that narrows results the most, and a saved search without one would match new listings everywhere, which is the spam Support asked us to avoid. I applied the same rule to the listings page so a saved search always returns the same listings there as it alerts on.
   - **Cost:** buyers can no longer browse across all areas by type or price alone. Three existing tests in `ListingPageTest` were rewritten to include an area.
7. We don't delete alerts when a saved search is removed, as we can't assume the user would want already alerted listings to be removed.

## Deliberately left out

1. Daily digest email.
2. Editing a saved search.
3. Amending or adding additional filter inputs.
4. UI for changing listing status.

## Potential future enhancements

1. A daily digest: one email per user per day from a scheduled command, with configurable frequency.
2. Prevent duplicate saved searches.
3. Present the user with the option to have alerts backfilled with already existing listings.
4. Add additional filters: price range, min / max beds, min / max bathrooms, and date added.

## Where the solution falls down

1. **Alert writes are per user.** The listener runs two or three queries for each matching user. That is fine at this size, but a listing matching thousands of users would require a bulk insert.
2. **One queued job per listing on the default queue,** so a bulk import would flood it; it needs batching and its own queue.
3. **No alert pruning.** An alert for a listing that is sold or under offer is hidden from the Alerts page but never deleted, so the alerts table only grows. Alerts are removed when a listing is deleted, but nothing prunes them otherwise. A scheduled command could clear alerts for listings that have been sold for a set period.

## Additional notes

Test the alert functionality by changing the status of a listing through Tinker. For example:

```bash
php artisan tinker --execute 'App\Models\Listing::where("status", "draft")->whereRelation("branch", "region", "Manchester")->first()?->update(["status" => "live", "listed_at" => now()]);'
```
