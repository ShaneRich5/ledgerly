---
paths:
  - 'tests/**/*.php'
---

# Tests

## Feature-first Pest tests using factories and RefreshDatabase
Prefer feature tests over unit tests (per `tests/Pest.php`, `RefreshDatabase` and `TestCase` are auto-applied to everything in `Feature/`). Build test data with model factories, not manual `Model::create`. Create new tests with `php artisan make:test --pest {Name}` (name only, no `Feature/` prefix). Group related tests under `tests/Feature/<Area>/` mirroring existing folders (`Auth/`, `Settings/`). Run the narrowest slice via `php artisan test --compact --filter=...` while iterating; run full `composer test` before finishing.
