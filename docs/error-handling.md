# Error handling

## Exception hierarchy

All SDK exceptions derive from `Kelver\Clinicorp\Exceptions\ClinicorpException`.

Current subtypes:

- `ConfigurationException` — invalid credentials/options/subscriber context;
- `ValidationException` — invalid local request/DTO data;
- `TransportException` — network/stream/JSON transport failures;
- `ApiException` — non-success Clinicorp HTTP response;
- `AuthenticationException` — HTTP 401/403;
- `RateLimitException` — HTTP 429.

## Recommended handling

```php
use Kelver\Clinicorp\Exceptions\ApiException;
use Kelver\Clinicorp\Exceptions\AuthenticationException;
use Kelver\Clinicorp\Exceptions\ConfigurationException;
use Kelver\Clinicorp\Exceptions\RateLimitException;
use Kelver\Clinicorp\Exceptions\TransportException;
use Kelver\Clinicorp\Exceptions\ValidationException;

try {
    $appointments = $clinicorp->appointments()->list($query);
} catch (AuthenticationException $e) {
    // Credentials rejected.
} catch (RateLimitException $e) {
    // Inspect retryAfterSeconds when present.
} catch (ValidationException|ConfigurationException $e) {
    // Local input/config problem: do not retry unchanged.
} catch (TransportException $e) {
    // Network/transport or invalid JSON.
} catch (ApiException $e) {
    // Other Clinicorp HTTP failure.
}
```

`ApiException` exposes safe metadata: `status`, `clinicorpError`, sanitized `payload`, `requestId` and `retryAfterSeconds` when available.

For non-2xx responses with invalid/non-JSON bodies, the SDK preserves the HTTP failure category without echoing the raw body into the exception message.

## HTTP 200 can still be an application-level failure

Direct appointment creation has been observed returning HTTP 200 with `PatientNameAlreadyExists` and **no appointment ID**.

```php
$appointment = $clinicorp->appointments()->create($data);

if ($appointment->id === null) {
    $result = $appointment->raw['Result'] ?? null;
    // Handle application-level failure or ambiguity.
}
```

For direct booking, success requires a real appointment ID and should be followed by list/read verification for critical workflows.

## Retry policy

The SDK does **not** automatically retry writes without proven idempotency, including appointment mutations/creation, patient creation, product orders, migration submissions, file uploads and CRM lead writes.

Consumers may implement bounded retry for safe reads, but should distinguish validation/config failures, auth failures, throttling, transport failures and generic API failures.

## Privacy design

Error/transport handling intentionally avoids retaining or displaying Authorization values, full URLs with query data, raw non-JSON bodies, patient/email/phone/document fields, suspicious dynamic keys and arbitrary upstream free text.

Exceptions are designed for safe operational diagnosis, not forensic dumps.

See [`upstream-observations.md`](upstream-observations.md) for evidence and privacy rules around live inspection.
