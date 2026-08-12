# Groups

Use `groups()` for Clinicorp group/franchise structure reads. These endpoints are authenticated with the API credential pair and currently do **not** receive configured `subscriber_id` from the SDK.

## Methods

| SDK method | Upstream operation | Return | Evidence |
|---|---|---|---|
| `groups()->subscribers()` | `GET /group/list_subscribers` | `mixed` | live-verified |
| `groups()->subscribersWithClinics()` | `GET /group/list_subscribers_clinics` | `mixed` | deterministic |

```php
$units = $clinicorp->groups()->subscribers();
$unitsWithClinics = $clinicorp->groups()->subscribersWithClinics();
```

## Important: not universal Subscriber ID discovery

A controlled normal/non-franchise account returned HTTP 200 with an empty list from `/group/list_subscribers`, while its configured Subscriber ID worked correctly on subscriber-scoped endpoints such as `businesses()->list()`.

Therefore:

- an empty result is not proof of bad credentials;
- do not automatically choose the first returned value as the current Subscriber ID;
- obtain account context from a trusted Clinicorp/account source or an existing working integration and validate it with a read-only subscriber-scoped call.

Both response shapes remain raw because the package has not established a stable cross-account group/franchise DTO contract.

See [`../authentication.md`](../authentication.md), [`../api-coverage.md`](../api-coverage.md) and [`../upstream-observations.md`](../upstream-observations.md).
