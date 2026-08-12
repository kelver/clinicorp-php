# Integration guide

This guide takes a consuming application from installation to a safe first Clinicorp request, then to controlled appointment integration.

## 1. Install

Until the first stable Packagist release:

```bash
composer config repositories.clinicorp vcs https://github.com/kelver/clinicorp-php.git
composer require kelver/clinicorp-php:dev-main
```

Before deployment/acceptance, pin a reviewed commit while the package is pre-v1:

```bash
composer require kelver/clinicorp-php:"dev-main#<reviewed-sha>"
composer show kelver/clinicorp-php
```

## 2. Configure credentials

Clinicorp uses HTTP Basic authentication with API Username + API Token. Many routes additionally need Subscriber ID account context.

```dotenv
CLINICORP_USERNAME=
CLINICORP_TOKEN=
CLINICORP_SUBSCRIBER_ID=
CLINICORP_BASE_URL=https://api.clinicorp.com/rest/v1
CLINICORP_TIMEOUT=15
CLINICORP_USER_AGENT=my-app/1.0 clinicorp-php
```

Read [`authentication.md`](authentication.md) before guessing or switching Subscriber ID.

## 3. Build/inject the client

Plain PHP:

```php
use Kelver\Clinicorp\ClinicorpClient;

$clinicorp = ClinicorpClient::make(
    username: (string) getenv('CLINICORP_USERNAME'),
    token: (string) getenv('CLINICORP_TOKEN'),
    subscriberId: getenv('CLINICORP_SUBSCRIBER_ID') ?: null,
);
```

Laravel applications should inject `ClinicorpClient`; see [`laravel.md`](laravel.md).

## 4. Prove credentials with read-only operations

If Subscriber ID is not known yet, professional listing is a useful credential-only read:

```php
$professionals = $clinicorp->professionals()->list();
```

Once subscriber context is configured, use:

```php
$clinics = $clinicorp->businesses()->list();
$professionals = $clinicorp->professionals()->list();
```

Use the IDs actually returned by Clinicorp. Do not send documentation placeholders.

`groups()->subscribers()` is not universal Subscriber ID discovery; a normal account can legitimately return an empty list there.

## 5. Select the Resource instead of raw HTTP

Use [`api-reference.md`](api-reference.md) or the agent [`agent/route-catalog.md`](agent/route-catalog.md) to map application intent to the SDK.

Examples:

```php
$clinicorp->patients()->get($patientId);
$clinicorp->procedures()->list();
$clinicorp->financial()->summary($range, $clinicId);
```

Use `ClinicorpClient::request()` only for a genuinely unmapped public API operation. If that happens, the operation should normally be proposed for Resource coverage rather than permanently duplicated in consumer code.

## 6. Respect raw response boundaries

When a method returns `mixed`, the SDK is explicitly saying the upstream response shape has not been evidenced strongly enough to freeze.

Do not create a permanent application-wide schema from one observed payload. Isolate current raw-field access so it can evolve when the SDK adds a tolerant DTO.

## 7. Internal booking flow

Recommended sequence:

```text
auth/subscriber
→ clinics
→ professionals
→ internal availability
→ resolve trustworthy patient identity when applicable
→ create
→ require returned appointment ID
→ list/verify
```

Availability:

```php
use Kelver\Clinicorp\DTO\Appointment\AvailableTimesQuery;

$slots = $clinicorp->appointments()->availableTimes(
    new AvailableTimesQuery(
        professionalId: $professionalId,
        clinicId: $clinicId,
        from: $date,
        to: $date,
    )
);
```

Creation:

```php
use Kelver\Clinicorp\DTO\Appointment\CreateAppointmentData;

$created = $clinicorp->appointments()->create(
    new CreateAppointmentData(
        patientName: 'Paciente Sintético',
        date: $date,
        fromTime: $from,
        toTime: $to,
        clinicId: $clinicId,
        dentistId: $professionalId,
        patientPersonId: $knownPatientId,
    )
);

if ($created->id === null) {
    // HTTP 200 alone is not proof of booking success.
}
```

Real integration evidence has observed HTTP 200 + `PatientNameAlreadyExists` without an appointment ID. See [`appointment-flow.md`](appointment-flow.md).

## 8. Public scheduling flow

Public scheduling uses Clinicorp `code_link` and separate operations. Never substitute internal IDs for `code_link`.

```php
$days = $clinicorp->appointments()->availableDays($query);
$times = $clinicorp->appointments()->onlineAvailableTimes($query);
$result = $clinicorp->appointments()->createOnlineScheduling($data);
```

## 9. Handle failures by SDK category

Catch specific SDK exceptions rather than parsing raw transport messages. See [`error-handling.md`](error-handling.md).

Writes are not automatically retried without proven idempotency.

## 10. Safe smoke testing

The repository includes `examples/live-smoke.php`. It starts read-only and enables a synthetic appointment write only when explicit smoke environment flags are set.

Never run live tests with real patient data just to learn a response schema.

## 11. Quality checks in consuming applications

The SDK itself exposes:

```bash
composer validate --strict
composer check
```

A consuming project should additionally run its own tests/static analysis over the integration code and pin the reviewed SDK version used in deployment.

## Next references

- [`api-reference.md`](api-reference.md) — exact operations and return posture.
- [`resources/appointments.md`](resources/appointments.md) — scheduling details.
- [`api-coverage.md`](api-coverage.md) — deterministic/live evidence.
- [`upstream-observations.md`](upstream-observations.md) — confirmed Clinicorp quirks.
