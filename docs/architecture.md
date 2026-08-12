# Architecture

`kelver/clinicorp-php` is an integration SDK, not a clone of Clinicorp. Its architecture keeps upstream transport quirks isolated while presenting a predictable PHP API.

## Core principles

1. Clinicorp's official public API documentation is upstream authority.
2. The SDK public API should be typed where evidence is strong and conservative where it is not.
3. The core remains framework-agnostic; Laravel is an optional adapter.
4. Each upstream domain is isolated behind a Resource.
5. HTTP details, authentication, casing and serialization stay out of consuming application code.
6. Writes are not automatically retried without proven idempotency.
7. Unknown response fields may be preserved in `raw` for forward compatibility.
8. Secrets and clinical/personal data never belong in logs, fixtures or repository evidence.

## Public structure

```text
src/
├── Auth/          credentials/account context
├── Contracts/     transport abstraction
├── DTO/           typed requests and evidenced responses
├── Exceptions/    stable failure categories
├── Http/          request/response/native transport
├── Laravel/       optional framework adapter
├── Resources/     domain-specific API surfaces
├── Support/       dates, identifiers, redaction, payload helpers
├── ClientOptions.php
└── ClinicorpClient.php
```

## Client and transport

`ClinicorpClient` owns credentials, options and a `Transport`. `NativeTransport` is the default implementation, but consumers/tests can inject another implementation through the `Transport` contract.

The client centralizes:

- base URL validation;
- HTTP Basic Authorization;
- User-Agent/Accept headers;
- request/response JSON handling;
- HTTP status → SDK exception mapping;
- safe upstream error metadata;
- raw relative-request escape hatch validation.

Resource code does not expose transport internals to normal consumers.

## Resource boundary

Each Resource owns endpoint-specific behavior:

```php
$clinicorp->appointments()->list($query);
$clinicorp->patients()->get($patientId);
$clinicorp->financial()->summary($range, $clinicId);
```

This is where upstream differences such as `subscriber_id` presence, route casing or even mutation-via-GET behavior remain isolated.

The SDK deliberately does **not** globally inject subscriber context because current Clinicorp routes disagree about where it belongs.

## DTO posture

Request/query DTOs validate and serialize known contracts before HTTP.

Response DTOs are introduced only where the project has enough evidence to do so safely. Tolerant response DTOs:

- accept known aliases;
- expose stable fields;
- retain the original response record in `raw` where applicable.

Resources remain `mixed` when the response shape is not sufficiently evidenced. Raw is an explicit uncertainty boundary, not an unfinished array API to be guessed by the consumer.

## Identifier normalization

Real integration evidence showed Clinicorp can care about JSON/query numeric type for entity IDs. The public API therefore accepts `int|string` where compatibility requires it, while `Support\Identifier` normalizes confirmed canonical decimal entity-ID strings at the wire boundary.

This behavior is intentionally narrow. Documents, phones, `code_link`, SKU/order codes and leading-zero identifiers remain strings.

## Error/privacy boundary

The exception hierarchy separates configuration, validation, transport, authentication, throttling and generic API failures.

High-risk parameters use `#[SensitiveParameter]`; error payloads are redacted before retention; unsafe request URLs/header/query shapes are rejected before transport.

See [`error-handling.md`](error-handling.md) and [`../SECURITY.md`](../SECURITY.md).

## Laravel adapter

`src/Laravel/` provides only integration glue:

- ServiceProvider auto-discovery;
- merged/publishable config;
- `ClinicorpClient` singleton binding;
- optional Facade alias.

It does not add endpoint semantics, DTO variants or retry behavior. The same core client remains the source of truth.

## Coverage/evidence architecture

`resources/upstream-observed-operations.json` contains the 49-operation observed inventory. Public gates verify that every exact HTTP method + endpoint pair appears in code, the human API reference and the agent route catalog.

The official Swagger remains upstream authority. Observed inventory/evidence is deliberately labeled as such until an official machine-readable specification is reconciled.

## Evolution

Do not create generic abstractions merely because two names look similar. New shared abstractions should follow demonstrated repetition and preserve existing public API compatibility.

Breaking public changes require explicit SemVer review. See [`versioning.md`](versioning.md).
