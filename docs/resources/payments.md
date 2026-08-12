# Payments

`payments()` is a **deferred compatibility Resource**. Existing methods remain available, but payment/reconciliation expansion is outside the v1 core unless a real consumer promotes it.

## Methods

| SDK method | Upstream operation | Return |
|---|---|---|
| `list($range, $dateType = null, $amountWithDiscounts = false, $includeTotalAmount = false)` | `GET /payment/list` | `mixed` |
| `listWithQuery($query)` | same | `mixed` |
| `healthInsuranceClaims($range, $type = 'ALL')` | `GET /payment/list_reconcile_claim` | `mixed` |
| `healthInsuranceClaimsWithQuery($query)` | same | `mixed` |

All current requests include configured `subscriber_id` and a `DateRange`.

```php
use Kelver\Clinicorp\DTO\Common\DateRange;
use Kelver\Clinicorp\DTO\Payment\PaymentListQuery;

$query = new PaymentListQuery(
    range: new DateRange('2026-08-01', '2026-08-31'),
    dateType: 'postDate',
    amountWithDiscounts: true,
    includeTotalAmount: true,
);

$result = $clinicorp->payments()->listWithQuery($query);
```

The typed query-object methods are the preferred stricter API for new code. Historical argument-based methods remain unchanged for compatibility, including their older exact-empty/whitespace behavior.

Observed flags are serialized as:

- `date_type=<value>` when present;
- `get_amount_with_discounts=X` when enabled;
- `include_total_amount=X` when enabled;
- reconciliation `type=<value>`.

No closed enum is published for `date_type` or reconciliation `type` because the complete upstream value set has not been established here.

Responses remain raw. Do not infer monetary precision, claim status enums, totals or pagination from a single payload.

See [`../v1-scope.md`](../v1-scope.md), [`../api-reference.md`](../api-reference.md) and [`../api-coverage.md`](../api-coverage.md).
