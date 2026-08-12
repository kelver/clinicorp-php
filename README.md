<p align="center">
  <img src="docs/assets/clinicorp-php-hero.webp" alt="Clinicorp PHP — unofficial PHP SDK for the Clinicorp API" width="900">
</p>

<p align="center">
  <strong>A typed, framework-agnostic PHP SDK for the public Clinicorp REST API.</strong><br>
  Built for predictable integrations, conservative contracts and real-world Laravel 12+ usage.
</p>

<p align="center">
  <img alt="PHP 8.2+" src="https://img.shields.io/badge/PHP-8.2%2B-777BB4?logo=php&logoColor=white">
  <img alt="Laravel 12+" src="https://img.shields.io/badge/Laravel-12%2B-FF2D20?logo=laravel&logoColor=white">
  <img alt="License MIT" src="https://img.shields.io/badge/license-MIT-2ea44f">
  <img alt="Observed API coverage" src="https://img.shields.io/badge/observed%20API-49%20operations-0f766e">
  <img alt="Status pre-v1" src="https://img.shields.io/badge/status-pre--v1-f59e0b">
</p>

# Clinicorp PHP

`kelver/clinicorp-php` is an **unofficial PHP SDK for Clinicorp**. It wraps the currently observed public REST API behind Resources, typed request DTOs, stable exceptions and an optional Laravel bridge.

Application code stays focused on intent:

```php
$clinicorp->appointments()->list($query);
$clinicorp->appointments()->create($data);
$clinicorp->patients()->get($patientId);
```

instead of duplicating authentication, raw endpoint paths, casing quirks and transport rules throughout your project.

> [!IMPORTANT]
> This project is not affiliated with or endorsed by Clinicorp. Clinicorp's official API documentation remains the upstream authority. This SDK documents its implementation and evidence level and deliberately avoids presenting unverified response shapes as official contracts.

## Highlights

- framework-agnostic PHP core;
- PHP **8.2+** with `ext-json`;
- optional **Laravel 12+** auto-discovery, config, container binding and Facade;
- typed request/query DTOs;
- typed responses only where evidence is strong enough;
- unknown typed-response fields preserved in `raw` where applicable;
- stable exception hierarchy;
- centralized HTTP Basic authentication and Subscriber ID context;
- conservative date and identifier normalization;
- no automatic retries for writes without proven idempotency;
- exact method + endpoint coverage ledger;
- documentation for humans and autonomous coding agents;
- deterministic lint, PHPStan, contract, privacy and API-surface gates.

The package currently maps **49 observed upstream operations across 17 Resources**. The intended `v1.0.0` stable boundary is **13 core domains / 40 operations**; CRM, migration, payment and sales remain compatibility/deferred surfaces.

## Requirements

- PHP `^8.2`;
- `ext-json`;
- `allow_url_fopen=1` when using the bundled native transport.

The core runtime has no third-party Composer dependency. PHPStan is development-only. Laravel support is optional.

**Compatibility policy:** PHP 8.2 is the declared minimum. PHP 8.4 is the maintainer runtime currently verified in practice. PHP 8.2/8.3 runtime execution is useful compatibility evidence but is not required merely to consume the package.

## Installation

Until the first stable Packagist release, install directly from GitHub:

```bash
composer config repositories.clinicorp vcs https://github.com/kelver/clinicorp-php.git
composer require kelver/clinicorp-php:dev-main
```

For deployment/acceptance before an immutable tag exists, pin a reviewed commit:

```bash
composer require kelver/clinicorp-php:"dev-main#<reviewed-sha>"
```

Confirm what Composer resolved:

```bash
composer show kelver/clinicorp-php
```

Do not patch `vendor/`. If the SDK serializes something incorrectly, fix the SDK so every consumer receives the same behavior.

## Configuration

Clinicorp uses an API username/token pair and, for many operations, a Subscriber ID account context.

```dotenv
CLINICORP_USERNAME="api-user"
CLINICORP_TOKEN="secret-token"
CLINICORP_SUBSCRIBER_ID="subscriber-context"
CLINICORP_BASE_URL="https://api.clinicorp.com/rest/v1"
CLINICORP_TIMEOUT=15
CLINICORP_USER_AGENT="my-application/1.0 clinicorp-php"
```

`subscriber_id` is **not** a clinic ID, patient ID, professional ID or public scheduling `code_link`. See [`docs/authentication.md`](docs/authentication.md).

## Plain PHP quickstart

```php
<?php

require __DIR__.'/vendor/autoload.php';

use Kelver\Clinicorp\ClientOptions;
use Kelver\Clinicorp\ClinicorpClient;

$clinicorp = ClinicorpClient::make(
    username: (string) getenv('CLINICORP_USERNAME'),
    token: (string) getenv('CLINICORP_TOKEN'),
    subscriberId: getenv('CLINICORP_SUBSCRIBER_ID') ?: null,
    options: new ClientOptions(
        baseUrl: getenv('CLINICORP_BASE_URL') ?: 'https://api.clinicorp.com/rest/v1',
        timeout: (float) (getenv('CLINICORP_TIMEOUT') ?: 15),
        userAgent: getenv('CLINICORP_USER_AGENT') ?: 'my-application/1.0 clinicorp-php',
    ),
);

$professionals = $clinicorp->professionals()->list();
```

Start read-only. A professional or clinic listing is a safer first proof than a booking write.

## Laravel 12+

The Laravel adapter stays outside the framework-agnostic core and uses normal package discovery, ServiceProvider, config publishing, container binding and Facade mechanisms.

Publish config when desired:

```bash
php artisan vendor:publish --tag=clinicorp-config
php artisan optimize:clear
```

Prefer dependency injection:

```php
use Kelver\Clinicorp\ClinicorpClient;

final class ClinicorpAgenda
{
    public function __construct(
        private readonly ClinicorpClient $clinicorp,
    ) {}

    public function clinics(): array
    {
        return $this->clinicorp->businesses()->list();
    }
}
```

Full guide: [`docs/laravel.md`](docs/laravel.md).

## Common usage

### Clinics and professionals

```php
$clinics = $clinicorp->businesses()->list();
$professionals = $clinicorp->professionals()->list();
```

Both have controlled live evidence in the current SDK evidence set.

### Internal appointment availability

```php
use Kelver\Clinicorp\DTO\Appointment\AvailableTimesQuery;

$availability = $clinicorp->appointments()->availableTimes(
    new AvailableTimesQuery(
        professionalId: $professionalId,
        clinicId: $clinicId,
        from: '2026-08-12',
        to: '2026-08-12',
    )
);
```

Availability remains raw until its response structure is safely evidenced.

### List appointments

```php
use Kelver\Clinicorp\DTO\Appointment\ListAppointmentsQuery;

$appointments = $clinicorp->appointments()->list(
    new ListAppointmentsQuery(
        from: '2026-08-12',
        to: '2026-08-12',
        businessId: $clinicId,
    )
);
```

### Create an appointment

```php
use Kelver\Clinicorp\DTO\Appointment\CreateAppointmentData;

$created = $clinicorp->appointments()->create(
    new CreateAppointmentData(
        patientName: 'Paciente Sintético',
        date: '2026-08-12',
        fromTime: '14:00',
        toTime: '14:30',
        clinicId: $clinicId,
        dentistId: $professionalId,
        patientPersonId: $knownPatientId,
        mobilePhone: '+55 21 90000-0000',
        email: 'synthetic@example.test',
    )
);

if ($created->id === null) {
    $result = $created->raw['Result'] ?? null;
    // HTTP may have succeeded while the domain operation did not.
}
```

A real integration observed HTTP 200 with `PatientNameAlreadyExists` and **no appointment ID**. Direct booking success therefore means a real returned ID, ideally followed by list/read verification.

### Patients

```php
$patient = $clinicorp->patients()->get($patientId);
```

Attribute search uses `PatientSearchQuery` but intentionally returns raw data until the shape is more strongly evidenced. Never infer patient identity from a name match alone.

## Internal booking vs public scheduling

Clinicorp exposes two distinct scheduling models:

- **internal/direct booking** — clinic/professional availability + direct appointment creation;
- **public/online scheduling** — Clinicorp `code_link` + separate public availability/create operations.

Do not mix identifiers or request DTOs between these flows. See [`docs/appointment-flow.md`](docs/appointment-flow.md).

## Resource map

The complete human route reference is [`docs/api-reference.md`](docs/api-reference.md).

| Resource | Purpose | Response posture |
|---|---|---|
| `analytics()` | analytics | raw |
| `appointments()` | internal/public scheduling | typed + raw boundaries |
| `businesses()` | clinics, chairs, internal availability | typed + raw |
| `crm()` | campaigns/leads | deferred, raw |
| `estimates()` | treatment/estimate reporting | raw |
| `files()` | file upload | raw write |
| `financial()` | financial reports | raw |
| `groups()` | franchise/group structures | raw |
| `migrations()` | migration submission/upload URL | deferred, raw writes |
| `operational()` | operational goals | raw |
| `patients()` | lookup/create/history | typed + raw boundaries |
| `payments()` | payment/reconciliation | deferred, raw |
| `procedures()` | procedures/specialties | typed |
| `products()` | product order | raw write |
| `professionals()` | professional discovery | typed |
| `sales()` | conversion/revenue | deferred, raw |
| `users()` | Clinicorp users | typed minimal DTO |

## A deliberately conservative SDK

When a Resource returns `mixed`, the response schema has not yet been safely established. Consumer code should not turn one observed payload into a permanent public contract.

Confirmed Clinicorp entity-ID fields may accept `int|string`; canonical decimal IDs are normalized to native integers at serialization time when safe. Documents, phones, `code_link`, order codes and leading-zero identifiers are deliberately excluded from blanket casting.

Clinicorp-specific typos and casing stay at the HTTP boundary. For example, the observed file-upload field `PatinetId` is emitted internally while consumer code uses the correctly named `patientId` property.

## Error handling

```php
use Kelver\Clinicorp\Exceptions\AuthenticationException;
use Kelver\Clinicorp\Exceptions\RateLimitException;
use Kelver\Clinicorp\Exceptions\TransportException;
use Kelver\Clinicorp\Exceptions\ApiException;

try {
    $clinics = $clinicorp->businesses()->list();
} catch (AuthenticationException $e) {
    // 401 / 403
} catch (RateLimitException $e) {
    // 429
} catch (TransportException $e) {
    // network / invalid JSON
} catch (ApiException $e) {
    // other Clinicorp HTTP failure
}
```

See [`docs/error-handling.md`](docs/error-handling.md).

## Testing and quality

```bash
composer validate --strict
composer install --no-interaction --prefer-dist
composer check
```

`composer check` runs lint, PHPStan level 8, deterministic behavior/privacy tests, PSR-4 loading, stable public/type fingerprints, v1 scope, exact 49-operation coverage, documentation contracts and sensitive-parameter checks.

Hosted GitHub Actions is available as an optional manual PHP 8.2/8.3/8.4 verification workflow.

## API evidence

The official Clinicorp Swagger is upstream authority. The repository has not yet reconciled a current machine-readable official OpenAPI document, so it distinguishes deterministic SDK evidence from controlled live verification.

See [`docs/api-coverage.md`](docs/api-coverage.md) and [`docs/upstream-observations.md`](docs/upstream-observations.md).

## Documentation

### For humans

1. [`docs/integration-guide.md`](docs/integration-guide.md) — end-to-end integration.
2. [`docs/api-reference.md`](docs/api-reference.md) — all 49 observed operations.
3. [`docs/resources/`](docs/resources/) — domain guides.
4. [`docs/authentication.md`](docs/authentication.md) — credentials and Subscriber ID.
5. [`docs/laravel.md`](docs/laravel.md) — Laravel 12+ adapter.
6. [`docs/error-handling.md`](docs/error-handling.md) — exceptions and privacy.
7. [`docs/api-coverage.md`](docs/api-coverage.md) — evidence ledger.

### For coding agents

- [`docs/agent/integration-playbook.md`](docs/agent/integration-playbook.md) — safe consumer integration workflow;
- [`docs/agent/route-catalog.md`](docs/agent/route-catalog.md) — deterministic intent → Resource/route catalog.

No private development history or chat context is required to consume the package.

## Security

Never commit or log Clinicorp username/token, Authorization headers, real Subscriber IDs in fixtures/examples, real patient/contact/document data, clinical payload dumps or migration source credentials.

See [`SECURITY.md`](SECURITY.md).

## Contributing

Contributions should be small, contract-driven and evidenced. Check Clinicorp's current official documentation before changing an endpoint or serializer, never invent missing upstream behavior, update tests/docs/coverage together, keep uncertain response structures raw, and run `composer check`.

## License

MIT. See [`LICENSE`](LICENSE).
