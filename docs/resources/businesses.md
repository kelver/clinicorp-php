# Businesses

Use `businesses()` for Clinicorp clinic/business discovery, chair lookup and the low-level internal availability operation that Clinicorp exposes under the business domain.

## Methods

| SDK method | Upstream operation | Return | Subscriber context | Evidence |
|---|---|---|---|---|
| `businesses()->list()` | `GET /business/list` | `list<Business>` | yes | **live-verified** |
| `businesses()->chairs($clinicId)` | `GET /business/list_chairs` | `mixed` | yes | deterministic |
| `businesses()->availableTimes($query)` | `GET /business/list_available_times` | `mixed` | **no** in current serializer | deterministic |

```php
$clinics = $clinicorp->businesses()->list();

foreach ($clinics as $clinic) {
    // $clinic->id
    // $clinic->name
    // $clinic->status
    // $clinic->raw
}
```

This is the preferred source of Clinicorp clinic/business IDs for subsequent booking and financial operations. A controlled real account has successfully executed this method.

`chairs($clinicId)` sends `subscriber_id` plus `Clinic_BusinessId`; its response remains raw pending controlled live shape evidence.

Internal availability uses `AvailableTimesQuery` and sends `professionalId`, `clinicId`, `fromDate=YYYYMMDD` and `toDate=YYYYMMDD`. Recent 2026 contract evidence does **not** include `subscriber_id` for this endpoint.

The same upstream availability operation is also exposed by `appointments()->availableTimes()` for domain ergonomics; it remains one API-coverage operation.

Canonical decimal Clinicorp entity-ID strings are normalized to native integers when safe. Textual/non-decimal identifiers and leading-zero strings are preserved.

See [`appointments.md`](appointments.md), [`../api-reference.md`](../api-reference.md) and [`../upstream-observations.md`](../upstream-observations.md).
