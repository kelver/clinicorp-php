# Sales

`sales()` is a **deferred compatibility Resource**. Existing methods remain available, but sales expansion is outside the v1 core unless a real consumer promotes it.

## Methods

| SDK method | Upstream operation | Return |
|---|---|---|
| `estimatesAndConversion($range, $businessId, $groupBy = 'month')` | `GET /sales/estimates_and_conversion` | `mixed` |
| `estimatesAndConversionWithQuery($query)` | same | `mixed` |
| `revenueBySpecialty($range, $businessId = null, $patientId = null)` | `GET /sales/expertise_revenue` | `mixed` |
| `revenueBySpecialtyWithQuery($query)` | same | `mixed` |

All current calls include configured `subscriber_id` and a date range.

New code should prefer the typed query-object variants:

```php
use Kelver\Clinicorp\DTO\Common\DateRange;
use Kelver\Clinicorp\DTO\Sales\EstimatesAndConversionQuery;

$result = $clinicorp->sales()->estimatesAndConversionWithQuery(
    new EstimatesAndConversionQuery(
        range: new DateRange('2026-08-01', '2026-08-31'),
        businessId: $clinicId,
        groupBy: 'month',
    )
);
```

The wire casing is endpoint-specific:

- estimates/conversion: `business_id` and optional `group_by`;
- expertise revenue: optional `businessId` and `patientId`.

Do not normalize these names across endpoints.

Historical argument-based methods retain their established whitespace/serialization behavior for compatibility. Query-object variants provide stricter blank handling without silently breaking existing callers.

Canonical decimal Clinicorp entity-ID strings are normalized to integers where confirmed. Responses remain `mixed`; do not invent revenue definitions, conversion formulas, specialty enums, currencies or pagination.

See [`../v1-scope.md`](../v1-scope.md), [`../api-reference.md`](../api-reference.md) and [`../api-coverage.md`](../api-coverage.md).
