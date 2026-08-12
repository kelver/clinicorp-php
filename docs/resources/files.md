# Files

## When to use it

Use `files()` for the observed Clinicorp file-upload operation. This is a **write** and the response stays raw until live structure is established.

The DTO deliberately hides an upstream spelling quirk from consumer code.

## Method

| SDK method | Upstream operation | Input | Return | Evidence |
|---|---|---|---|---|
| `files()->upload($data)` | `POST /file/upload` | `UploadFileData` | `mixed` | deterministic |

## Upload data

```php
use Kelver\Clinicorp\DTO\File\UploadFileData;

$result = $clinicorp->files()->upload(
    new UploadFileData(
        url: 'https://files.example.test/synthetic.pdf',
        patientId: $patientId,
        patientName: 'Paciente Sintético',
        responseWebhookUrl: 'https://example.test/clinicorp/file-callback',
    )
);
```

At least one of `url` or `localFile` is required. Optional patient/webhook context is omitted when blank.

## Upstream `PatinetId` typo

The observed Clinicorp wire contract contains `PatinetId`. The SDK public DTO does **not** copy that typo: consumer code uses `patientId`; only `UploadFileData::toPayload()` emits the upstream spelling.

Canonical decimal patient entity IDs are normalized to native integers when safe. Non-decimal and leading-zero identifiers remain strings.

## Return contract and safety

The response is currently `mixed`. Do not infer a permanent file ID/URL/status schema until a controlled live upload confirms it.

The SDK does not automatically retry `files()->upload()`: retrying a write after an ambiguous transport failure could duplicate upstream effects.

Files may contain clinical/personal data. Never log raw upload payloads, commit real patient file URLs/data, or store production responses in fixtures.

See [`../api-reference.md`](../api-reference.md) and [`../upstream-observations.md`](../upstream-observations.md).
