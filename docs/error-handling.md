# Error handling

All exceptions extend `Kelver\Clinicorp\Exceptions\ClinicorpException`.

| Exception | Meaning |
|---|---|
| `ConfigurationException` | Invalid credentials, options or missing Subscriber ID |
| `ValidationException` | Invalid input, detected before any request |
| `TransportException` | Network failure or non-JSON body |
| `ApiException` | Non-2xx response |
| `AuthenticationException` | HTTP 401/403 |
| `RateLimitException` | HTTP 429, with `retryAfterSeconds` when sent |
| `UnexpectedResponseException` | HTTP 2xx whose body is not the documented shape |

## Successful status, undocumented body

Clinicorp can refuse an operation with HTTP 200. Direct appointment creation has been observed answering `PatientNameAlreadyExists`.

```php
use Kelver\Clinicorp\Exceptions\UnexpectedResponseException;

try {
    $created = $clinicorp->appointments()->create(/* ... */);
} catch (UnexpectedResponseException $e) {
    $e->result;          // 'PatientNameAlreadyExists' when Clinicorp sent a single token
    $e->writeOperation;  // true: verify before retrying, the change may have been applied
    $e->payload;         // raw body; may contain personal data, do not log it
}
```

After `appointments()->create()` or `createOnlineScheduling()`, treat the booking as done only when `$created[0]->id` is set. An empty list or a record without an id is not a confirmation.

## Retries

The SDK never retries. Do not retry writes without first checking whether they were applied.

`ApiException` exposes `status`, `clinicorpError`, a redacted `payload`, `requestId` and `retryAfterSeconds`.
