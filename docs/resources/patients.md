# Patients

Use `patients()` for patient lookup/search, creation, birthdays, appointment history and estimate totals. Patient identity is sensitive and must not be inferred casually from partial matches.

## Methods

| SDK method | Upstream operation | Input | Return | Subscriber context |
|---|---|---|---|---|
| `get($patientId)` | `GET /patient/get` | patient ID | `Patient` | yes |
| `search($query)` | `GET /patient/get` | `PatientSearchQuery` | `mixed` | yes |
| `create($data)` | `POST /patient/create` | `CreatePatientData` | `Patient` | payload |
| `birthdays($date = null)` | `GET /patient/birthdays` | optional date | `list<Patient>` | yes |
| `appointments($patientId)` | `GET /patient/list_appointments` | patient ID | `AppointmentCollection` | no in current serializer |
| `estimateTotals($query)` | `GET /patient/list_estimates` | `PatientEstimateTotalsQuery` | `mixed` | yes |

## Exact ID lookup

```php
$patient = $clinicorp->patients()->get($patientId);
```

The current query uses `subscriber_id` plus `PatientId`.

## Attribute search

```php
use Kelver\Clinicorp\DTO\Patient\PatientSearchQuery;

$result = $clinicorp->patients()->search(
    new PatientSearchQuery(
        document: $document,
        email: $email,
        phone: $phone,
        name: $name,
    )
);
```

At least one non-blank criterion is required. Search intentionally returns `mixed` because Clinicorp may vary its shape depending on the criterion.

**Never infer patient identity from name alone.** For appointment creation, reuse an existing patient/person ID only after the application has trustworthy identity evidence.

## Create a patient

```php
use Kelver\Clinicorp\DTO\Patient\CreatePatientData;

$patient = $clinicorp->patients()->create(
    new CreatePatientData(
        name: 'Paciente Sintético',
        email: 'synthetic@example.test',
        phone: '+55 21 90000-0000',
        birthDate: '1990-01-01',
    )
);
```

The configured subscriber is sent as `subscriber_id`. Optional blank fields are omitted. Duplicate-ignore switches are only sent when explicitly enabled; the SDK does not silently bypass Clinicorp duplicate protection.

## History and totals

`birthdays()` returns tolerant `Patient` DTOs. `appointments($patientId)` returns an `AppointmentCollection` and currently sends only `PatientId`, without subscriber context. `estimateTotals()` remains raw pending live schema evidence.

## Privacy

Patient names, documents, phones, emails, birth dates and identifiers are sensitive. Examples/fixtures must remain synthetic, and raw production payloads should never be committed or logged.

See [`appointments.md`](appointments.md), [`../authentication.md`](../authentication.md) and [`../upstream-observations.md`](../upstream-observations.md).
