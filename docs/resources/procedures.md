# Procedures

Use `procedures()` for Clinicorp procedure and specialty discovery.

## Methods

| SDK method | Upstream operation | Return | Subscriber context |
|---|---|---|---|
| `procedures()->list()` | `GET /procedures/list` | `list<Procedure>` | no |
| `procedures()->specialties()` | `GET /procedures/list_specialties` | `list<Specialty>` | yes |

```php
$procedures = $clinicorp->procedures()->list();
$specialties = $clinicorp->procedures()->specialties();
```

Both methods return tolerant typed DTOs and preserve unknown upstream fields in `raw`.

The current procedure-list contract is account-authenticated and sends **no** `subscriber_id` or clinic filter. Specialties are a separate subscriber-scoped operation. Do not add filters or subscriber context to `list()` merely for consistency.

Procedure and specialty identifiers may be numeric or textual, so DTO IDs intentionally use `int|string|null`.

No specialty/procedure enum or clinical relationship is invented by the SDK. Treat names/descriptions as upstream data.

See [`../api-reference.md`](../api-reference.md) and [`../upstream-observations.md`](../upstream-observations.md).
