# Migrations

`migrations()` is a **deferred compatibility Resource**. It exposes the observed Clinicorp migration submission/upload-URL operations without promoting migration tooling into the v1 core.

## Methods

| SDK method | Upstream operation | Input | Return |
|---|---|---|---|
| `createFromConnection($data)` | `POST /migration/connection` | `CreateConnectionMigrationData` | `mixed` |
| `createFromFile($data)` | `POST /migration/file` | `CreateFileMigrationData` | `mixed` |
| `uploadUrl($fileName)` | `POST /migration/file/upload` | file name | `mixed` |
| `getUploadUrl($fileName)` | same as above | file name | `mixed` |

`getUploadUrl()` is the preferred semantic alias; `uploadUrl()` is retained for compatibility and serializes the same request.

```php
use Kelver\Clinicorp\DTO\Migration\CreateFileMigrationData;

$result = $clinicorp->migrations()->createFromFile(
    new CreateFileMigrationData(
        fileName: 'synthetic-backup.sql',
        databaseType: 'MySQL',
        migrationType: 'Full',
    )
);
```

Connection migrations may contain database host/user/password information. Those constructor arguments and outbound payloads are treated as sensitive. Never log them or commit real migration credentials.

The current wire envelope includes `SubscriptionId` and a nested `DataAccess` object. The SDK preserves the observed casing rather than normalizing it to other Resources.

All methods are writes or write-adjacent operations. They are not automatically retried. Responses remain raw until controlled live evidence supports stable typing.

See [`../v1-scope.md`](../v1-scope.md), [`../api-reference.md`](../api-reference.md) and [`../upstream-observations.md`](../upstream-observations.md).
