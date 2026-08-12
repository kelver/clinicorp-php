# Professionals

Use `professionals()` to discover Clinicorp professionals/dentists for scheduling and other integration flows.

## Method

| SDK method | Upstream operation | Return | Evidence |
|---|---|---|---|
| `professionals()->list($fromOnlineScheduling = false)` | `GET /professional/list_all_professionals` | `list<Professional>` | **live-verified** |

```php
$professionals = $clinicorp->professionals()->list();
```

The default call sends an **empty query**. It does not inject `subscriber_id`.

When explicitly requested:

```php
$professionals = $clinicorp->professionals()->list(true);
```

it sends:

```text
fromOnlineScheduling=true
```

The tolerant `Professional` DTO currently exposes `id`, `name`, `cpf` and `raw`. `raw` preserves unknown upstream fields for forward compatibility.

A controlled real account has successfully executed the default professional listing. Use the IDs actually returned by Clinicorp; documentation placeholders are never valid runtime identifiers.

Do not conflate a Clinicorp professional with a generic security/user record. `users()` is a separate Resource.

See [`appointments.md`](appointments.md), [`../api-reference.md`](../api-reference.md) and [`../api-coverage.md`](../api-coverage.md).
