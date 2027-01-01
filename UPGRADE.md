# Upgrading from the earlier dev-main to 1.0

1.0 follows the official contract, so most call sites change. Full signatures: [API reference](docs/api-reference.md).

## Calls take named arguments

| Before | 1.0 |
|---|---|
| `appointments()->list(new ListAppointmentsQuery(...))` | `appointments()->list(from:, to:, businessId:, ...)` |
| `appointments()->create(new CreateAppointmentData(...))` | `appointments()->create(patientName:, date:, ...)` |
| `appointments()->availableTimes(...)` | `businesses()->availableTimes($professionalId, $clinicId, $from, $to)` |
| `patients()->search(new PatientSearchQuery(phone: $p))` | `patients()->search(phone: $p)` |
| `patients()->create(new CreatePatientData(...))` | `patients()->create(name:, ...)` (`phone` → `mobilePhone`, `document` → `otherDocumentId`) |
| `estimates()->list(new DateRange(...), $clinic)` | `estimates()->list(from:, to:, clinicId:)` (also analytics, financial, operational) |
| `files()->upload(new UploadFileData(...))` | `files()->upload(new FileUpload(url:, localFile:, ...))` |
| `migrations()->uploadUrl($name)` | `migrations()->requestUploadUrls(new MigrationUpload($name))` |
| `sales()->*WithQuery(...)`, `payments()->listWithQuery(...)` | the method without `WithQuery` |

## Return values

- `appointments()->info()`, `operational()->missGoals()`, `financial()->cashFlow()` and `financial()->payments()` return one row per month (`list<T>`).
- Collections are plain arrays (`list<T>`); `AppointmentCollection` and `->items` are gone.
- `appointments()->create()` returns `list<CreatedAppointment>`: read `$created[0]->id`. Refusals raise `UnexpectedResponseException`.
- `confirm()`, `cancel()`, `changeStatus()` return the affected appointments. There is no `success` flag.
- `patients()->get()` returns `?Patient`; `search()` returns `list<Patient>`.
- `appointments()->get()` takes `(codeLink, id)` and returns a list.
- Properties follow official names, for example `Appointment::$status` is `AgendaItem::$statusId`.

## Removed because the official API does not have them

- `professionalId` filter on the agenda: filter by `$item->dentistId` in your application.
- `ignoreSameDocument` (patient), `campaignId` (CRM lead).
- `groupBy` on schedule occupation, `includeHolidays`, `categoryColor` on create: documented as ignored.

## Behavior changes

- `businessId` on the agenda, average installments, sales goals and conversion is optional.
- `groupBy` no longer defaults to `month` on average installments and estimates/conversion: pass it if you need monthly rows. Without it, conversion returns a single summary by status.
- `operational()->missGoals()` / `salesGoals()` include unit-wide goals unless `onlyClinicGoals: true`.
- `includeCanceled: true` now reaches the API as documented.
- Only documented `CHAIR` scheduling should send `scheduleToId` / `scheduleToType`.
- `cancel()` sends `id` as a string, as the contract declares.
