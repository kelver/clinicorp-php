# Analytics

## When to use it

Use `analytics()` for Clinicorp aggregate analytic results over a date range. The SDK currently exposes this as a **raw read** because the response schema has not yet been safely established with live evidence.

## Methods

| SDK method | Upstream operation | Input | Return | Context | Evidence |
|---|---|---|---|---|---|
| `analytics()->results($range)` | `GET /analytics/list_results` | `DateRange` | `mixed` | configured Subscriber ID | deterministic |

## Parameters

`DateRange` accepts two `DateTimeInterface|string` values and serializes them as `from=YYYY-MM-DD` and `to=YYYY-MM-DD`. The SDK adds `subscriber_id` from configured credentials.

```php
use Kelver\Clinicorp\DTO\Common\DateRange;

$results = $clinicorp->analytics()->results(
    new DateRange('2026-08-01', '2026-08-31')
);
```

## Return contract

The current return type is intentionally `mixed`.

Do not invent a DTO from one consumer payload. If application code must inspect this response before the SDK types it, isolate that raw access so it can evolve when stronger evidence exists.

No pagination, dimensions, enum values or grouping semantics should be inferred beyond fields actually returned and documented by Clinicorp.

See [`../api-reference.md`](../api-reference.md) and [`../api-coverage.md`](../api-coverage.md).
