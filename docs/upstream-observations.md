# Upstream observations

This file records **evidence-backed** Clinicorp quirks or ambiguity. It is not a substitute for the official Swagger.

## Confirmed observations

### Authentication is HTTP Basic

API Username and API Token form the HTTP Basic credential pair. Subscriber ID is separate account context and is not part of the Authorization header.

### Subscriber ID is route-specific

The SDK does not inject `subscriber_id` globally. Current contract evidence includes it on some business/patient/financial/appointment routes and omits it on others.

### `/group/list_subscribers` is not universal Subscriber ID discovery

A controlled normal/non-franchise account returned HTTP 200 and an empty list while its configured subscriber context worked on subscriber-scoped reads. Treat the endpoint as group/franchise structure, not a required authentication bootstrap step.

### Business and professional reads are live-verified

Controlled account calls succeeded for `GET /business/list` and `GET /professional/list_all_professionals`.

The default professional request sends no query. `professionals()->list(true)` sends `fromOnlineScheduling=true`.

### Numeric entity IDs are wire-type-sensitive

A real consumer observed Clinicorp rejecting a canonical numeric entity ID serialized as a JSON string while accepting the same value as a native integer.

The SDK therefore keeps `int|string` public signatures but normalizes canonical decimal **entity-ID fields** to native integers when safe.

This is not a general digit-string coercion rule. Phone numbers, documents, `code_link`, order/SKU codes, leading-zero identifiers and arbitrary digit strings remain textual unless confirmed otherwise.

### Direct appointment create can return HTTP 200 without creating an appointment

A real consumer reached `POST /appointment/create_appointment_by_api` and received HTTP 200 containing `PatientNameAlreadyExists` without an appointment ID.

Consequences:

- HTTP 200 alone is not booking success;
- `appointments()->create()` preserves scalar application results under `Appointment::raw['Result']`;
- a returned appointment ID remains mandatory for confirmed create success;
- critical booking should be followed by list/read verification;
- existing patients should only be reused after trustworthy identity resolution.

### Internal availability route

Clinicorp exposes internal clinic/professional slot lookup under `GET /business/list_available_times`. The SDK exposes it through both `businesses()->availableTimes()` and `appointments()->availableTimes()` while counting one upstream operation.

Recent 2026 evidence does **not** send `subscriber_id` to this operation.

### Public scheduling is separate

Public/online scheduling uses `code_link` and separate appointment endpoints. Do not mix it with internal clinic/professional availability.

### `change_status` is a mutation exposed as GET

`GET /appointment/change_status` is preserved as the upstream HTTP method, but consumers must treat it operationally as a write and should not retry it blindly.

### Upstream spelling quirks stay at the boundary

Observed operation names include `/appointment/get_avaliable_days` and `/appointment/get_avaliable_times_calendar`. SDK method names use correct English while preserving upstream paths internally.

Observed file-upload serialization contains `PatinetId`; consumer code uses `patientId`, and only the HTTP boundary emits the upstream spelling.

### Procedure listing has no current query parameters

`GET /procedures/list` is account-authenticated and currently receives neither subscriber context nor clinic filter. Specialties are a separate subscriber-scoped operation.

### Patient appointment history omits subscriber in the current contract

`GET /patient/list_appointments` currently uses `PatientId` without `subscriber_id`.

### Migration upload alias

`migrations()->uploadUrl()` remains for compatibility. `getUploadUrl()` is the preferred semantic alias; both serialize the same `POST /migration/file/upload` request.

## Not fully reconciled

### Official machine-readable OpenAPI discovery

Clinicorp's official Swagger UI remains the authority, but the repository has not yet reliably located/reconciled its current machine-readable OpenAPI/Swagger JSON through the bounded official-host probe.

`composer official-openapi` probes only the official Clinicorp docs host and prints metadata/diff if it locates a spec. Until a real document is found and reviewed, the observed operation inventory remains evidence, not an official contract snapshot.

### Raw response typing

Many Resources return `mixed` because a stable live response shape has not yet been captured. Promotion to DTOs should follow controlled structural evidence, tolerant parsing, preserved unknown fields and synchronized tests/docs.

## Privacy rule for live evidence

Never store real patient names, documents, phones/emails, Subscriber IDs, Authorization headers/tokens, appointment IDs tied to real people, or full response dumps. Prefer value-free field/type/count descriptions.
