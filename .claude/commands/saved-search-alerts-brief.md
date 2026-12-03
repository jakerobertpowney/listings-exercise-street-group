---
description: Record of the brief agreed through /task for the saved-search alerts feature (reference only, not a task to run)
---

# Saved-search alerts: agreed brief

This is the brief agreed with Claude through the `/task` command before any code was written, in its final form. Two amendments were made during the build and are folded in as if they had been there from the start: an area became required for saved searches and for filtered listing searches, and indexes were added to the saved search criteria columns after the phase 2 review.

It is kept here as a record of how the work was directed. It is not an instruction to carry out.

## Goal

Allow a user to save their search (listing filters) and get one in-app alert when a newly live listing matches. This saves them re-checking the site without flooding them with notifications, which Support asked for.

## Context

- **Existing filters:** `ListingController@index` filters on `property_type`, `max_price`, `min_bedrooms` and `region` (via the branch). A saved search stores the same four, and matching uses the same semantics.
- **New models:** `SavedSearch` (belongs to a user) and `Alert` (user + listing, unique on that pair), plus a pivot recording which saved searches matched. Each gets a factory. The criteria columns on `saved_searches` are indexed.
- **Trigger:** nothing in the app currently makes a listing live, so there is no controller to hook into. A `ListingObserver`, attached to `Listing` with `#[ObservedBy]`, dispatches a `ListingWentLive` event carrying the listing.
  - It fires on `created` when the status is Live, and on `updated` when the status changed and is now Live. Live to Sold does not fire it.
  - A queued listener, `GenerateAlertsForListing`, runs after the database commit. It finds matching saved searches through a model scope, `SavedSearch::query()->matchingListing($listing)`, which is one SQL query against `saved_searches`, and creates the alerts. The listener holds no matching rules itself.
  - `matchingListing` requires the saved search's area to equal the listing's. The other three criteria treat null as "any".
  - The listener is auto-discovered from `app/Listeners` and is not also registered by hand, which would run it twice.
  - Live to Under offer to Live fires the event again; the unique constraint on user + listing prevents a second alert.
- **Routes:** `GET /saved-searches`, `POST /saved-searches`, `DELETE /saved-searches/{savedSearch}` and `GET /alerts`, all scoped to `$request->user()`, with a policy on delete.
- **Front end:** a "Save this search" button on `Listings/Index.vue`, new `SavedSearches/Index.vue` and `Alerts/Index.vue` pages, and nav links in `AppLayout.vue`.
- **Tests:** PHPUnit feature tests in the style of `ListingPageTest`, using factories and `assertInertia`.

## Constraints

- **Dependencies:** none added.
- **Project rules:**
  - Payloads go through API Resources, unwrapped.
  - Only Live listings are returned to the front end.
  - Paginated lists use `id` as a tiebreaker.
  - Select options come from the backend enum.
  - No auth plumbing is added.
- **Area required to save:** a saved search must include an area. The server rejects one without it, and "Save this search" stays disabled until an area is applied. The other three criteria are optional.
- **Area required to search:** the listings page loads unfiltered without an area, but any other filter used without one is rejected. This changes the existing behaviour of the listings index. The show page is unchanged.
- **Saved searches with no area:** rows saved before the rule are left in place and never match a listing. No data is deleted.
- **Duplicates:** a listing that matches several of a user's saved searches produces one alert, which records every saved search it matched.
- **No backfill:** a saved search only alerts on listings that go live after it was saved.
- **Product edges:**
  - A price drop on an already-live listing does not alert.
  - Deleting a saved search keeps the alerts it already produced.
  - An alert whose listing is no longer live is hidden from the Alerts page.
- **Out of scope:** emails and the daily digest (described only), read/unread state, editing a saved search, price ranges, backfill, and any UI for publishing a listing.
- **Git:** work on a new `saved-search-alerts` branch; no commits unless asked.

## Done when

- New feature tests pass for each of these:
  - **Saved searches:** create, list and delete.
  - **Validation:** a saved search with no area is rejected, including one that has other filters set.
  - **Listings page:** a search without an area is rejected, and the unfiltered page still loads.
  - **Ownership:** a user cannot see or delete another user's searches or alerts.
  - **Event:** `ListingWentLive` is dispatched when a listing is created live and when its status changes to Live, and not on other updates such as a price edit on a live listing or Live to Sold.
  - **Matching**, exercised through the listener:
    - A matching search gets an alert and a non-matching one gets none.
    - One listing matching two searches creates one alert.
    - A search saved after the listing went live gets no alert.
  - **Parity:** for a set of criteria, a listing the index returns when filtered by them is also matched by `matchingListing` for a saved search holding the same criteria, and a listing the index excludes is not matched. Every case carries an area, and a saved search with no area never matches.
  - **Alerts page:** shows the user's alerts.
- `php artisan test`, `vendor/bin/pint --test` and `vendor/bin/phpstan analyse` all pass.
- In the browser, a search can be saved from the listings page, seen on the Saved searches page and deleted.

## Phases

1. **Saved searches, end to end**
   - **Back end:** `saved_searches` migration, `SavedSearch` model and factory, form request with the area-required rule, policy, resource, controller and the three routes. The listings index request requires an area whenever another filter is used.
   - **Front end:** "Save this search" button on the listings page (disabled until an area is applied), the area check on the filter form, the Saved searches page with delete, and a nav link.
   - **Tests:** create, list and delete; validation rejects a search with no area; the listings page rejects a search with no area; a user cannot see or delete another user's searches.
   - **Browser check:** save a search from the listings page, see it listed, delete it.
   - **Review focus:** the data model and criteria columns, since the next phase builds on them.

2. **Alert generation**
   - **Back end:**
     - `alerts` migration with the unique user + listing constraint, plus the matched-searches pivot.
     - `Alert` model and factory.
     - `ListingObserver`, the `ListingWentLive` event and the queued `GenerateAlertsForListing` listener.
     - The `matchingListing` scope on `SavedSearch`, and indexes on the criteria columns it reads.
   - **Front end:** none.
   - **Tests:** the event tests, the matching tests through the listener, the parity test against the index filters, and deleting a saved search keeping its alerts.
   - **Review focus:** the matching rules and the trigger conditions, which carry most of the feature's risk.

3. **Alerts page**
   - **Back end:** alert resource, controller and `GET /alerts`, scoped to the user and hiding alerts whose listing is no longer live.
   - **Front end:** the Alerts page and a nav link.
   - **Tests:** the Alerts page shows the user's alerts; a user cannot see another user's alerts.
   - **Final checks:** full `php artisan test`, `vendor/bin/pint --test` and `vendor/bin/phpstan analyse`, then the report against "Done when".

## Mode

Build in phases. Pause after each phase and ask for a code review before continuing.
