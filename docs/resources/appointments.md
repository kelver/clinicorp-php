# Appointments

Appointments are the most evidence-sensitive Resource in the package. Clinicorp exposes **internal/direct calendar operations** and a separate **public/online scheduling flow**; the SDK keeps those contracts separate.

Start with [`../appointment-flow.md`](../appointment-flow.md) for the operational sequence.

## Internal/direct scheduling

| SDK method | Upstream operation | Input | Return | Subscriber context |
|---|---|---|---|---|
| `list($query)` | `GET /appointment/list` | `ListAppointmentsQuery` | `AppointmentCollection` | yes |
| `get($id, $codeLink)` | `GET /appointment/get_appointment` | appointment ID + `code_link` | `Appointment` | yes |
| `info($query)` | `GET /appointment/list_info` | `AppointmentInfoQuery` | `mixed` | yes |
| `availableTimes($query)` | `GET /business/list_available_times` | `AvailableTimesQuery` | `mixed` | **no** in current serializer |
| `create($data)` | `POST /appointment/create_appointment_by_api` | `CreateAppointmentData` | `Appointment` | **no** in current body |
| `confirm($id)` | `POST /appointment/confirm_appointment` | appointment ID | `AppointmentMutationResult` | yes |
| `cancel($id)` | `POST /appointment/cancel_appointment` | appointment ID | `AppointmentMutationResult` | yes |
| `changeStatus($id, $statusId)` | `GET /appointment/change_status` | appointment ID + status ID | `AppointmentMutationResult` | no |
| `statuses()` | `GET /appointment/status_list` | none | `list<AppointmentStatus>` | yes |
| `categories()` | `GET /appointment/list_categories` | none | `list<AppointmentCategory>` | no |
| `occupation($query)` | `GET /appointment/schedule_occupation` | `ScheduleOccupationQuery` | `ScheduleOccupationCollection` | yes |

`availableTimes()` is an SDK-domain alias for the upstream business availability operation; `businesses()->availableTimes()` and `appointments()->availableTimes()` still count as one upstream route.

## Public/online scheduling

| SDK method | Upstream operation | Return | Subscriber context |
|---|---|---|---|
| `availableDays($query)` | `GET /appointment/get_avaliable_days` | `mixed` | yes |
| `onlineAvailableTimes($query)` | `GET /appointment/get_avaliable_times_calendar` | `mixed` | yes |
| `createOnlineScheduling($data)` | `POST /appointment/create_online_scheduling` | `OnlineSchedulingResult` | no |
| `get($id, $codeLink)` | `GET /appointment/get_appointment` | `Appointment` | yes |

Public scheduling depends on Clinicorp `code_link`. The SDK never fabricates one. Do not substitute internal clinic/professional IDs for it.

## Listing

```php
use Kelver\Clinicorp\DTO\Appointment\ListAppointmentsQuery;

$appointments = $clinicorp->appointments()->list(
    new ListAppointmentsQuery(
        from: '2026-08-12',
        to: '2026-08-12',
        businessId: $clinicId,
        patientId: $patientId,
        professionalId: $professionalId,
    )
);
```

`businessId` is required. Optional blank patient/professional filters are omitted.

## Internal availability

```php
use Kelver\Clinicorp\DTO\Appointment\AvailableTimesQuery;

$slots = $clinicorp->appointments()->availableTimes(
    new AvailableTimesQuery(
        professionalId: $professionalId,
        clinicId: $clinicId,
        from: '2026-08-12',
        to: '2026-08-12',
    )
);
```

The current wire query uses `professionalId`, `clinicId`, `fromDate=YYYYMMDD` and `toDate=YYYYMMDD`. Recent 2026 contract evidence does **not** send `subscriber_id` to this route. The response stays `mixed` pending live shape evidence.

## Creating an internal appointment

```php
use Kelver\Clinicorp\DTO\Appointment\CreateAppointmentData;

$created = $clinicorp->appointments()->create(
    new CreateAppointmentData(
        patientName: 'Paciente Sintético',
        date: '2026-08-12',
        fromTime: '10:00',
        toTime: '10:30',
        clinicId: $clinicId,
        dentistId: $professionalId,
        patientPersonId: $knownPatientId,
        mobilePhone: '+55 21 90000-0000',
        email: 'synthetic@example.test',
    )
);
```

Required wire fields are `PatientName`, `date`, `fromTime`, `toTime`, `Clinic_BusinessId` and `Dentist_PersonId`. The current direct-create body does not inject `subscriber_id`.

### Numeric IDs are wire-type-sensitive

Real integration evidence showed Clinicorp rejecting numeric entity IDs serialized as strings while accepting the same IDs as native integers. Public signatures remain `int|string`; canonical decimal **entity-ID** strings are normalized at the HTTP boundary when safe.

Do not apply this rule to documents, phones, `code_link`, order codes, leading-zero identifiers or arbitrary digit strings.

### HTTP 200 is not necessarily booking success

A controlled real consumer observed HTTP 200 with `PatientNameAlreadyExists` and **no appointment ID**.

```php
$created = $clinicorp->appointments()->create($data);

if ($created->id === null) {
    $result = $created->raw['Result'] ?? null;
    // No confirmed booking exists yet.
}
```

A successful direct create must produce a real appointment ID; critical integrations should then list/read the appointment to verify it. If a trustworthy existing patient identity is known, resolve/reuse that Clinicorp patient rather than guessing from name alone.

## Mutations

```php
$clinicorp->appointments()->confirm($appointmentId);
$clinicorp->appointments()->cancel($appointmentId);
$clinicorp->appointments()->changeStatus($appointmentId, $statusId);
```

`changeStatus()` is operationally a write even though Clinicorp exposes it as GET. Do not automatically retry mutations. Retrieve valid status IDs from `statuses()` rather than inventing enums.

## Evidence

Deterministic request coverage exists across the appointment surface. Live evidence currently confirms numeric entity-ID wire typing and the HTTP-200 `PatientNameAlreadyExists` behavior, but the full successful booking/create/list/cancel chain remains a separate live verification task.

See [`../api-coverage.md`](../api-coverage.md) and [`../upstream-observations.md`](../upstream-observations.md).
