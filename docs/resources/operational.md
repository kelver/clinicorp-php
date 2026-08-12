# Operational

Use `operational()` for Clinicorp operational goal/report reads over a date range.

## Methods

| SDK method | Upstream operation | Business/clinic ID | Return |
|---|---|---|---|
| `missGoals($range, $businessId = null)` | `GET /operational/list_misses_goals` | optional | `mixed` |
| `salesGoals($range, $businessId)` | `GET /operational/list_sales_goals` | required | `mixed` |

Both operations include configured `subscriber_id`, the `DateRange` fields `from`/`to`, and the observed flag `isAPI=X`.

```php
use Kelver\Clinicorp\DTO\Common\DateRange;

$range = new DateRange('2026-08-01', '2026-08-31');

$misses = $clinicorp->operational()->missGoals($range, $clinicId);
$goals = $clinicorp->operational()->salesGoals($range, $clinicId);
```

`businessId` is optional for `missGoals()` and required for `salesGoals()`. Canonical decimal entity-ID strings are normalized to native integers when safe.

Responses remain `mixed`. Do not infer KPI definitions, units, goal status enums, grouping rules or pagination beyond what Clinicorp explicitly returns and documents.

See [`../api-reference.md`](../api-reference.md), [`../api-coverage.md`](../api-coverage.md) and [`../upstream-observations.md`](../upstream-observations.md).
