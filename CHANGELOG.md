# Changelog

Notable changes to `kelver/clinicorp-php`. The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/) and Semantic Versioning.

## [1.0.2] - 2027-01-01

### Fixed

- `operational()->missGoals()` and `salesGoals()`: `from` and `to` were always null because real accounts send them in lowercase. Both spellings are read.

### Added

- `from` and `to` on schedule occupation rows, which real accounts send although the contract does not list them.

## [1.0.1] - 2027-01-01

Eight reads failed with `UnexpectedResponseException` on a real account, which answers them differently from the official contract.

### Fixed

- `appointments()->statuses()`, `users()->list()`, `payments()->healthInsuranceClaims()` and `procedures()->list()` accept the wrapped list (`list`, `listClaim`, or account-specific keys).
- `appointments()->info()`, `operational()->missGoals()`, `financial()->cashFlow()` and `financial()->payments()` read the one-row-per-month answer.

### Changed

- Those last four methods now return `list<T>` instead of a single object. A single documented object arrives as a list of one.

## [1.0.0] - 2027-01-01

First stable release. The SDK is now generated from Clinicorp's official OpenAPI contract (53 operations). **Breaking** for anyone on the earlier `dev-main`: see [UPGRADE.md](UPGRADE.md).

### Added

- Operations that were missing: `patients()->update()`, `franchise()->createGoal()`, `franchise()->updateGoal()`, `sales()->opportunities()`.
- Typed response objects for every documented response field, request objects for list bodies, enums for closed values.
- Missing inputs: agenda `includeAssigns` and `includeDeleted`, patient address fields, appointment `categoryId`, upload `patientImportedId`, `patientOtherDocument`, `fileName`, `fileNotes`, estimate `status`, payment `searchType`, `excludeCanceled`.
- Franchise goal target value, sent in the field named after the goal type.
- `changeStatus()` accepts several appointments.
- Specialty revenue exposes its dynamic keys as `revenueByExpertise`.
- `UnexpectedResponseException` for a successful status with an undocumented body.
- Contract sync and drift check, code generator, contract tests, real-HTTP transport test, read-only account check (`examples/live-check.php`).
- PHP 8.5 in the CI matrix.

### Fixed

- `confirm()`, `cancel()` and `changeStatus()` raised `TypeError` on the documented list response.
- File upload sent the patient as `PatinetId`.
- `includeCanceled` was sent as `1` instead of `X`.
- Product order `clinic` (a document number) was converted to an integer.
- Goal queries always sent `isAPI`, discarding unit-wide goals.
- Franchise unit listing accepts the empty list that non-franchise accounts receive.
- Occupancy, agenda status and other fields were read under names the API does not use.

### Removed

- The previous request and query DTOs, and inputs the official API does not declare (agenda professional filter, `ignoreSameDocument`, lead `campaignId`).
- Inputs the official API documents as ignored (`includeHolidays`, occupation grouping, category color).

### Not yet verified against a real account

- `cancel()` sends `id` as a string while `confirm()` sends a number, as the contract declares.
- Appointment dates are sent as `YYYY-MM-DD`; the official example shows a full date-time.
- `fromOnlineScheduling` is sent as `true` in the query string.
- The shape of a refused appointment creation.
- Every write operation.
