# Appointment flows

Clinicorp exposes two different scheduling concepts. The SDK keeps them separate.

## Internal-calendar booking

Recommended sequence:

1. authenticate / select Subscriber ID;
2. `businesses()->list()`;
3. `professionals()->list()`;
4. `appointments()->availableTimes()` for clinic + professional;
5. select an actually free returned slot;
6. when trustworthy patient identity data already exists, resolve the existing Clinicorp patient before the write;
7. `appointments()->create()`;
8. require a **non-null appointment ID** before treating create as successful;
9. `appointments()->list()` to verify round-trip;
10. `appointments()->cancel()` for synthetic smoke cleanup and verify absence from the active list.

`CreateAppointmentData` maps to `POST /appointment/create_appointment_by_api`.

Required SDK fields map to `PatientName`, `date`, `fromTime`, `toTime`, `Clinic_BusinessId` and `Dentist_PersonId`. Optional fields currently include phone/email, `Patient_PersonId`, categories, procedures and schedule target fields.

Recent contract evidence does not inject `subscriber_id` in the direct-create body.

### Numeric entity IDs

A real consumer proved that Clinicorp can reject numeric entity IDs encoded as strings and accept the same IDs encoded as native integers. The public PHP DTOs retain `int|string` compatibility, while canonical decimal entity-ID strings are normalized to integers at serialization time.

The rule is restricted to confirmed entity-ID fields. Documents, phone numbers, `code_link`, leading-zero identifiers and other textual digit strings are not blanket-cast.

### HTTP 200 without appointment creation

A real direct-create attempt returned HTTP 200 with `PatientNameAlreadyExists` and no appointment ID. Transport success must therefore not be confused with booking success.

```php
$created = $clinicorp->appointments()->create($data);

if ($created->id === null) {
    $result = $created->raw['Result'] ?? null;
    // No confirmed appointment exists yet.
}
```

If the workflow can safely identify an existing patient, use `patients()->search()` first and retry only after resolving a real Clinicorp patient/person ID. Never infer the ID from name alone.

### Internal availability

`appointments()->availableTimes()` delegates to upstream `GET /business/list_available_times`. Dates are serialized as `YYYYMMDD` and recent 2026 evidence does **not** send `subscriber_id` to this route.

## Public/online scheduling

This uses Clinicorp's public booking `code_link` and is not interchangeable with internal booking.

- `appointments()->availableDays()` -> `/appointment/get_avaliable_days`;
- `appointments()->onlineAvailableTimes()` -> `/appointment/get_avaliable_times_calendar`;
- `appointments()->createOnlineScheduling()` -> `/appointment/create_online_scheduling`;
- `appointments()->get($id, $codeLink)` -> `/appointment/get_appointment`.

The SDK never invents a `code_link`; obtain it from Clinicorp configuration/public booking context.

## Mutations

- `confirm($id)` — POST confirmation;
- `cancel($id)` — POST cancellation;
- `changeStatus($id, $statusId)` — GET mutation as exposed by upstream.

Status IDs/names should come from `statuses()`. Do not invent status values. Writes are not automatically retried without proven idempotency.

See [`resources/appointments.md`](resources/appointments.md), [`api-coverage.md`](api-coverage.md) and [`upstream-observations.md`](upstream-observations.md).
