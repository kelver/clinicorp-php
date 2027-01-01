<p align="center">
  <img src="docs/assets/clinicorp-php-hero.webp" alt="Clinicorp PHP — unofficial PHP SDK for the Clinicorp API" width="900">
</p>

# Clinicorp PHP

Unofficial PHP SDK for the [official Clinicorp REST API](https://api.clinicorp.com/api-docs/). Not affiliated with or endorsed by Clinicorp.

The SDK is generated from Clinicorp's OpenAPI contract: **all 53 documented operations**, their inputs under the official wire names, and typed response objects for every documented response field.

- PHP 8.2+, `ext-json`, `allow_url_fopen=1` for the bundled transport
- no runtime dependencies; optional Laravel 12+ bridge

## Install

```bash
composer config repositories.clinicorp vcs https://github.com/kelver/clinicorp-php
composer require kelver/clinicorp-php:^1.0
```

## Use

```php
use Kelver\Clinicorp\ClinicorpClient;

$clinicorp = ClinicorpClient::make(
    username: $_ENV['CLINICORP_USERNAME'],
    token: $_ENV['CLINICORP_TOKEN'],
    subscriberId: $_ENV['CLINICORP_SUBSCRIBER_ID'] ?? null,
);

$clinics = $clinicorp->businesses()->list();

$agenda = $clinicorp->appointments()->list(
    from: '2026-08-01',
    to: '2026-08-31',
    businessId: $clinics[0]->id,
    includeCanceled: true,
);

$created = $clinicorp->appointments()->create(
    patientName: 'Paciente Teste',
    date: '2026-08-12',
    fromTime: '14:00',
    toTime: '14:30',
    clinicId: $clinics[0]->id,
    dentistId: $professionalId,
    categoryId: $categoryId,
);
```

Resources: `analytics`, `appointments`, `businesses`, `crm`, `estimates`, `files`, `financial`, `franchise`, `groups`, `migrations`, `operational`, `patients`, `payments`, `procedures`, `products`, `professionals`, `sales`, `users`.

Every method, argument and return type is listed in the [API reference](docs/api-reference.md).

## Conventions

- Arguments are named. Required ones are exactly those the official contract marks as required.
- `null` means "not sent". On `patients()->update()` an empty string clears the field.
- Identifiers accept `int|string` and are sent with the type the contract declares.
- Dates accept `DateTimeInterface`, `YYYY-MM-DD` or RFC 3339.
- Response objects use camelCase properties, are nullable, and keep the untouched record in `raw`.
- A successful status with an undocumented body raises `UnexpectedResponseException`; see [error handling](docs/error-handling.md).
- `confirm()`, `cancel()` and `changeStatus()` return the affected appointments. An empty list means nothing was affected.

The SDK follows the published contract. Where a real account behaves differently, report it with value-free evidence.

## Check your account

```bash
php examples/live-check.php
```

Read-only. Needs `CLINICORP_USERNAME`, `CLINICORP_TOKEN` and `CLINICORP_SUBSCRIBER_ID`; reports by field name where real responses differ from the contract.

## More

- [Upgrading from the earlier dev-main](UPGRADE.md)
- [Review prompt for consuming projects](docs/consumer-review-prompt.md)
- [Authentication](docs/authentication.md) · [Laravel](docs/laravel.md) · [Error handling](docs/error-handling.md)
- [How the SDK follows the official API](docs/architecture.md)
- [Security](SECURITY.md) · [Changelog](CHANGELOG.md) · MIT license
