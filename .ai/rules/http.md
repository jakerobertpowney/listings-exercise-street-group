---
paths:
  - 'app/Http/**'
---

# Http

## Requests resolve as the seeded demo user; no auth plumbing
This project is an exercise focused on feature development, not auth plumbing. Every API request is resolved as the seeded demo user; use the `ActAsDemoUser` middleware for routes that need an authenticated user.
Build user-scoped work against `$request->user()` / `auth()->user()` exactly as in a normal app (ownership, scoping, policies).
Do not build login, registration, or token flows.

## Order paginated listings with `id` as a tiebreaker
When returning listings to the front end, always add `id` as a secondary sort after the primary column (e.g. `listed_at`, then `id`).
Without it, listings sharing a `listed_at` can be ordered differently between page requests, which duplicates or skips rows as you page through.

## Only return Live listings to the front end by default
When returning listings to the front end, restrict them to `status = ListingStatus::Live` unless the requirement explicitly says otherwise.
Draft, UnderOffer and Sold listings must not be returned by default.

## Shape controller payloads with API Resources
When a controller returns data to the front end, pass it through an Eloquent API Resource (`app/Http/Resources`) where possible, so the resource controls the structure of the payload.
A hand-built array is fine as the top-level payload when a controller returns several values, as `ListingController@index` does; each model-backed value inside it should still go through its own resource.

## Resources are unwrapped: no `data` envelope on Inertia props
`JsonResource::withoutWrapping()` is set in `AppServiceProvider::boot()`. Inertia props are consumed directly by Vue, so the extra `data` envelope around every resource just gets in the way.
Single resources and non-paginated collections arrive unwrapped; do not read them via `.data` in the front end or re-wrap them.
Paginated collections keep their `data` / `links` / `meta` structure regardless.
