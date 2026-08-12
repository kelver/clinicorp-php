# Financial

Use `financial()` for Clinicorp financial reporting reads. The current response shapes remain `mixed` because they have deterministic request coverage but have not yet been frozen from controlled live payloads.

## Methods

| SDK method | Upstream operation | Business/clinic ID | Return |
|---|---|---|---|
| `averageInstallments($range, $businessId, $groupBy = 'month')` | `GET /financial/average_installments` | required | `mixed` |
| `cashFlow($range, $businessId)` | `GET /financial/list_cash_flow` | required | `mixed` |
| `invoices($range, $businessId = null)` | `GET /financial/list_invoices` | optional | `mixed` |
| `payments($range, $businessId)` | `GET /financial/list_payments` | required | `mixed` |
| `receipts($range, $businessId = null)` | `GET /financial/list_receipt` | optional | `mixed` |
| `summary($range, $businessId = null)` | `GET /financial/list_summary` | optional | `mixed` |

All current operations include configured `subscriber_id` plus the `DateRange` fields `from` and `to` as `YYYY-MM-DD`.

```php
use Kelver\Clinicorp\DTO\Common\DateRange;

$range = new DateRange('2026-08-01', '2026-08-31');

$summary = $clinicorp->financial()->summary($range, $clinicId);
$cashFlow = $clinicorp->financial()->cashFlow($range, $clinicId);
```

`averageInstallments()` additionally sends `group_by` when non-blank. No closed enum is published for this value because the upstream allowed set has not been established strongly enough.

Canonical decimal business/clinic IDs are normalized to native integers at the wire boundary when safe. Textual and leading-zero identifiers are preserved.

Do not infer currency, precision, accounting status enums, pagination or grouping semantics from method names or a single raw response.

See [`../api-reference.md`](../api-reference.md), [`../api-coverage.md`](../api-coverage.md) and [`../upstream-observations.md`](../upstream-observations.md).
