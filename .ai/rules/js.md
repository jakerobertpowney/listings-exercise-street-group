---
paths:
  - 'resources/js/**'
---

# Js

## De-duplicate regions when building the area filter from branches
Area options for filters are generated from the available branches' `region`. Several branches share a region, so de-duplicate before rendering the area filter (or any similar branch-derived option list), as `ListingFilters.vue` does with a `Set`.

## Seed filter state from the server; the query string is the source of truth
Initialise filter forms from the server-provided `filters` prop (which the controller builds from the query string), not from local-only state.
This keeps the filter form intact across a refresh, a shared link or the back button. The query string is the single source of truth for filter state.

## Drop blank filter fields before submitting
When submitting filters, omit blank fields rather than sending them empty, so the URL stays clean (no `?region=&max_price=`).
