# Laravel integration

Laravel support is an optional adapter around the framework-agnostic `ClinicorpClient`.

The adapter targets **Laravel 12+** and uses standard package discovery, `Illuminate\Support\ServiceProvider`, container binding, configuration merge/publish and Facade mechanisms rather than coupling the SDK core to the framework.

## Installation

Until the first stable Packagist release:

```bash
composer config repositories.clinicorp vcs https://github.com/kelver/clinicorp-php.git
composer require kelver/clinicorp-php:dev-main
```

For pre-v1 deployment/acceptance, pin the reviewed commit.

## Discovery

Composer exposes:

- `Kelver\Clinicorp\Laravel\ClinicorpServiceProvider` as an auto-discovered provider;
- `Clinicorp` as the optional Facade alias.

The provider binds the same core `ClinicorpClient` singleton and does not add endpoint behavior or Laravel-specific DTOs.

## Configuration

Publish the package config when desired:

```bash
php artisan vendor:publish --tag=clinicorp-config
```

Environment values:

```dotenv
CLINICORP_USERNAME=
CLINICORP_TOKEN=
CLINICORP_SUBSCRIBER_ID=
CLINICORP_BASE_URL=https://api.clinicorp.com/rest/v1
CLINICORP_TIMEOUT=15
CLINICORP_USER_AGENT=my-app/1.0 clinicorp-php
```

`CLINICORP_SUBSCRIBER_ID` is Clinicorp account context, not a clinic ID, professional ID or public scheduling `code_link`.

A blank/whitespace Subscriber ID is normalized to `null` by the Laravel adapter so credential-only reads can still be used while account context is being established.

After changing environment configuration:

```bash
php artisan optimize:clear
php artisan config:cache
```

## Dependency injection

Prefer DI over constructing clients in application services:

```php
use Kelver\Clinicorp\ClinicorpClient;

final class SyncClinicorp
{
    public function __construct(
        private ClinicorpClient $clinicorp,
    ) {}
}
```

A simple container smoke:

```bash
php artisan tinker
```

```php
$clinicorp = app(\Kelver\Clinicorp\ClinicorpClient::class);
get_class($clinicorp);
$clinicorp->professionals()->list();
```

Do not dump the full credentials/config object into shared logs.

With a proven Subscriber ID, a basic read-only integration smoke is:

```php
$clinicorp->businesses()->list();
$clinicorp->professionals()->list();
```

Use IDs returned by Clinicorp. Documentation placeholders are never runtime values.

## Facade

The optional Facade advertises the stable v1 Resources. Deferred compatibility Resources remain available through `ClinicorpClient` without being promoted as the primary Laravel API.

## Consumer acceptance

A consuming Laravel application should at minimum run:

```bash
composer validate --strict
composer show kelver/clinicorp-php
php artisan optimize:clear
php artisan config:cache
php artisan about
php artisan test
```

Then verify that `app(ClinicorpClient::class)` resolves and that a controlled read-only Clinicorp request succeeds.

If the application runs PHPStan/Larastan, include package-consuming integration code in the application's normal static-analysis gate.

## Package-side validation

`tests/laravel-bridge.php` uses synthetic Illuminate stubs to lock provider/config/Facade behavior without making Illuminate a core runtime dependency. A real consuming application remains the best acceptance proof for framework boot/discovery behavior.

See [`integration-guide.md`](integration-guide.md), [`authentication.md`](authentication.md) and [`agent/integration-playbook.md`](agent/integration-playbook.md).
