# Users

Use `users()` for the observed Clinicorp security-user listing. This is separate from `professionals()`; a Clinicorp user record should not be assumed to represent a schedulable professional.

## Method

| SDK method | Upstream operation | Return | Subscriber context |
|---|---|---|---|
| `users()->list()` | `GET /security/list_users` | `list<User>` | yes |

```php
$users = $clinicorp->users()->list();

foreach ($users as $user) {
    // $user->id
    // $user->name
    // $user->raw
}
```

The minimal tolerant `User` DTO exposes only stable identifier/name aliases plus `raw` for unknown upstream fields. It intentionally does not invent roles, permissions, authentication status or professional relationships.

The request currently includes configured `subscriber_id`. Response behavior has deterministic coverage; controlled live response evidence is still pending.

See [`professionals.md`](professionals.md), [`../api-reference.md`](../api-reference.md) and [`../api-coverage.md`](../api-coverage.md).
