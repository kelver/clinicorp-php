# Estimates

Use `estimates()` for Clinicorp treatment/estimate reads. The Resource is part of v1 core, but response typing remains conservative until real payload shapes are safely evidenced.

## Methods

| SDK method | Upstream operation | Input | Return | Subscriber context |
|---|---|---|---|---|
| `estimates()->get($treatmentId)` | `GET /estimates/get` | treatment ID | `mixed` | yes |
| `estimates()->list($range, $clinicId = null)` | `GET /estimates/list` | `DateRange` + optional clinic ID | `mixed` | yes |

```php
use Kelver\Clinicorp\DTO\Common\DateRange;

$estimate = $clinicorp->estimates()->get($treatmentId);
$estimates = $clinicorp->estimates()->list(
    new DateRange('2026-08-01', '2026-08-31'),
    $clinicId,
);
```

`get()` sends `subscriber_id` and `treatment_id`. `list()` sends `subscriber_id`, `from`, `to` and optional `clinic_id`.

A treatment/estimate ID is not a patient ID. Do not conflate those identifiers.

Both methods return `mixed`. Do not infer monetary precision, status enums, pagination or treatment/patient relationships from a single sample.

Canonical decimal Clinicorp entity-ID strings are normalized to integers at serialization time when safe; non-decimal and leading-zero identifiers remain strings.

See [`../api-reference.md`](../api-reference.md) and [`../upstream-observations.md`](../upstream-observations.md).
