---
paths:
  - 'app/Enums/**'
---

# Enums

## Select options come from the backend enum, not the front end
Option lists for selects are defined once on the backend enum and passed to the page as props; never hardcode or duplicate them in the front end.
Give the enum a `label()` method and a static `options()` returning `list<array{value: string, label: string}>`, as `PropertyType::options()` does.
