# Agent integration playbook

This document is for coding agents integrating `kelver/clinicorp-php` into a consuming application. It is intentionally about **using the public package**, not the package's private project-management history.

## Required reading order

1. [`../../README.md`](../../README.md)
2. [`../authentication.md`](../authentication.md)
3. [`route-catalog.md`](route-catalog.md)
4. the relevant [`../resources/`](../resources/) guide
5. [`../api-coverage.md`](../api-coverage.md) when response evidence matters
6. [`../upstream-observations.md`](../upstream-observations.md) before working around a Clinicorp quirk

## Non-negotiable rules

- Do not invent endpoints, request fields, enums, pagination, statuses or clinical semantics.
- Prefer Resource methods over raw `ClinicorpClient::request()`.
- Do not globally inject Subscriber ID; preserve route-specific serialization.
- Treat `mixed` returns as intentionally unstable upstream shapes.
- Never infer patient identity from name alone.
- Do not expose tokens, Authorization headers, real Subscriber IDs or patient data in logs/tests/commits.
- Do not automatically retry writes without proven idempotency.
- Do not treat HTTP 200 direct appointment creation as success without a real appointment ID.

## Installation intent

Before adding custom HTTP code, check whether the intent already maps to a Resource in [`route-catalog.md`](route-catalog.md).

Until a stable package tag exists, a consuming application may install/pin the Git repository:

```bash
composer config repositories.clinicorp vcs https://github.com/kelver/clinicorp-php.git
composer require kelver/clinicorp-php:"dev-main#<reviewed-sha>"
```

Never patch installed `vendor/` code; propose the fix upstream in the SDK.

## Credential bootstrap

Normal credential model:

```text
API Username + API Token -> HTTP Basic
Subscriber ID            -> route-specific account context
```

When Subscriber ID is unknown, first prove API credentials with a route that does not require it, such as `professionals()->list()`. Do not assume `groups()->subscribers()` is a universal account-context lookup.

## Choosing IDs

Use IDs returned from Clinicorp reads. Do not substitute placeholders such as `X`, `Y` or `<CLINIC_ID>`.

The SDK may normalize canonical decimal **entity IDs** from `string` to native `int` at the wire boundary because real Clinicorp behavior showed JSON/query type can matter. Never copy this into a blanket application cast for documents, phones, codes or leading-zero identifiers.

## Internal booking algorithm

```text
1. Resolve authenticated client + validated subscriber context.
2. clinics = businesses()->list()
3. professionals = professionals()->list()
4. slots = appointments()->availableTimes(...)
5. choose a returned/free slot
6. resolve trustworthy existing patient identity when applicable
7. created = appointments()->create(...)
8. require created->id !== null
9. appointments()->list(...) and verify the booking
10. for synthetic smoke: cancel and verify active-list cleanup
```

If `created->id === null`, inspect only the documented safe application result boundary such as `raw['Result']`; do not assume transport success created an appointment.

## Public scheduling algorithm

Public scheduling is distinct and requires a real Clinicorp `code_link`:

```text
availableDays(code_link)
-> onlineAvailableTimes(code_link, date)
-> createOnlineScheduling(...)
```

Do not translate internal IDs into `code_link` or fabricate one.

## Raw response handling

For `mixed` responses:

1. isolate current raw access in one application boundary;
2. do not spread inferred field names throughout the consumer;
3. do not create fake enums/status semantics;
4. if stable typing is needed, gather sanitized structural evidence and propose a DTO/parser change to the SDK.

## Error handling

Prefer the SDK exception hierarchy. Do not parse exception message strings to identify HTTP state when typed exception/status metadata exists.

On writes, ambiguous transport failure requires business-specific reconciliation before retry. A network error after sending a write may mean the upstream effect already happened.

## Laravel consumer

Use dependency injection:

```php
public function __construct(
    private \Kelver\Clinicorp\ClinicorpClient $clinicorp,
) {}
```

Do not construct a second client from `.env` inside application services. Laravel's package config/provider owns that wiring.

## Completion criteria for a consumer integration

An integration change is ready when:

- it uses the intended Resource/DTO rather than duplicated raw HTTP;
- credentials and sensitive patient data are not logged/committed;
- identifiers come from trusted Clinicorp/application context;
- raw responses are isolated where unavoidable;
- application tests cover the consumer behavior;
- a read-only controlled request proves configuration before write operations;
- write flows define how success/ambiguity/cleanup are verified.
