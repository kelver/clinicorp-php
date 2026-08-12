# API reference

`kelver/clinicorp-php` currently maps **49 observed Clinicorp operations across 17 Resources**.

This reference describes the SDK surface, not a substitute upstream contract. Clinicorp's official API documentation remains the authority. Response shapes stay `mixed` where the project does not yet have enough evidence to freeze a typed public contract.

Evidence vocabulary:

- **TESTED** — deterministic request/serialization/parsing coverage exists;
- **LIVE_VERIFIED** — controlled real-account behavior has also been observed;
- **mixed** — response intentionally remains raw until stronger evidence exists.

## Complete operation index

| Domain | Upstream operation | SDK method | Return posture | Context | Evidence |
|---|---|---|---|---|---|
| analytics | GET `/analytics/list_results` | `analytics()->results()` | `mixed` | subscriber | TESTED |
| appointment | POST `/appointment/cancel_appointment` | `appointments()->cancel()` | `AppointmentMutationResult` | subscriber | TESTED |
| appointment | GET `/appointment/change_status` | `appointments()->changeStatus()` | `AppointmentMutationResult` | auth only | TESTED |
| appointment | POST `/appointment/confirm_appointment` | `appointments()->confirm()` | `AppointmentMutationResult` | subscriber | TESTED |
| appointment | POST `/appointment/create_appointment_by_api` | `appointments()->create()` | `Appointment` | auth only/current payload | TESTED; partial live behavior |
| appointment | POST `/appointment/create_online_scheduling` | `appointments()->createOnlineScheduling()` | `OnlineSchedulingResult` | auth only/current payload | TESTED |
| appointment | GET `/appointment/get_appointment` | `appointments()->get()` | `Appointment` | subscriber + code_link | TESTED |
| appointment | GET `/appointment/get_avaliable_days` | `appointments()->availableDays()` | `mixed` | subscriber | TESTED |
| appointment | GET `/appointment/get_avaliable_times_calendar` | `appointments()->onlineAvailableTimes()` | `mixed` | subscriber | TESTED |
| appointment | GET `/appointment/list_info` | `appointments()->info()` | `mixed` | subscriber | TESTED |
| appointment | GET `/appointment/list` | `appointments()->list()` | `AppointmentCollection` | subscriber | TESTED |
| appointment | GET `/appointment/list_categories` | `appointments()->categories()` | `list<AppointmentCategory>` | auth only | TESTED |
| appointment | GET `/appointment/schedule_occupation` | `appointments()->occupation()` | `ScheduleOccupationCollection` | subscriber | TESTED |
| appointment | GET `/appointment/status_list` | `appointments()->statuses()` | `list<AppointmentStatus>` | subscriber | TESTED |
| business | GET `/business/list_available_times` | `businesses()->availableTimes() / appointments()->availableTimes()` | `mixed` | auth only | TESTED |
| business | GET `/business/list_chairs` | `businesses()->chairs()` | `mixed` | subscriber | TESTED |
| business | GET `/business/list` | `businesses()->list()` | `list<Business>` | subscriber | LIVE_VERIFIED |
| crm | POST `/crm/add_leads` | `crm()->addLead()` | `mixed` | subscriber | TESTED |
| crm | GET `/crm/list_active_campaigns` | `crm()->activeCampaigns()` | `mixed` | subscriber | TESTED |
| estimate | GET `/estimates/get` | `estimates()->get()` | `mixed` | subscriber | TESTED |
| estimate | GET `/estimates/list` | `estimates()->list()` | `mixed` | subscriber | TESTED |
| file | POST `/file/upload` | `files()->upload()` | `mixed` | auth only/current payload | TESTED |
| financial | GET `/financial/average_installments` | `financial()->averageInstallments()` | `mixed` | subscriber | TESTED |
| financial | GET `/financial/list_cash_flow` | `financial()->cashFlow()` | `mixed` | subscriber | TESTED |
| financial | GET `/financial/list_invoices` | `financial()->invoices()` | `mixed` | subscriber | TESTED |
| financial | GET `/financial/list_payments` | `financial()->payments()` | `mixed` | subscriber | TESTED |
| financial | GET `/financial/list_receipt` | `financial()->receipts()` | `mixed` | subscriber | TESTED |
| financial | GET `/financial/list_summary` | `financial()->summary()` | `mixed` | subscriber | TESTED |
| group | GET `/group/list_subscribers_clinics` | `groups()->subscribersWithClinics()` | `mixed` | auth only | TESTED |
| group | GET `/group/list_subscribers` | `groups()->subscribers()` | `mixed` | auth only | LIVE_VERIFIED |
| migration | POST `/migration/connection` | `migrations()->createFromConnection()` | `mixed` | subscriber in payload | TESTED |
| migration | POST `/migration/file` | `migrations()->createFromFile()` | `mixed` | subscriber in payload | TESTED |
| migration | POST `/migration/file/upload` | `migrations()->uploadUrl() / getUploadUrl()` | `mixed` | subscriber in payload | TESTED |
| operational | GET `/operational/list_misses_goals` | `operational()->missGoals()` | `mixed` | subscriber | TESTED |
| operational | GET `/operational/list_sales_goals` | `operational()->salesGoals()` | `mixed` | subscriber | TESTED |
| patient | POST `/patient/create` | `patients()->create()` | `Patient` | subscriber in payload | TESTED |
| patient | GET `/patient/get` | `patients()->get() / patients()->search()` | `Patient / mixed` | subscriber | TESTED |
| patient | GET `/patient/birthdays` | `patients()->birthdays()` | `list<Patient>` | subscriber | TESTED |
| patient | GET `/patient/list_estimates` | `patients()->estimateTotals()` | `mixed` | subscriber | TESTED |
| patient | GET `/patient/list_appointments` | `patients()->appointments()` | `AppointmentCollection` | auth only | TESTED |
| payment | GET `/payment/list_reconcile_claim` | `payments()->healthInsuranceClaims() / healthInsuranceClaimsWithQuery()` | `mixed` | subscriber | TESTED |
| payment | GET `/payment/list` | `payments()->list() / listWithQuery()` | `mixed` | subscriber | TESTED |
| procedure | GET `/procedures/list` | `procedures()->list()` | `list<Procedure>` | auth only | TESTED |
| procedure | GET `/procedures/list_specialties` | `procedures()->specialties()` | `list<Specialty>` | subscriber | TESTED |
| product | POST `/products/orders` | `products()->createOrder()` | `mixed` | auth only/current payload | TESTED |
| professional | GET `/professional/list_all_professionals` | `professionals()->list()` | `list<Professional>` | auth only | LIVE_VERIFIED |
| sales | GET `/sales/estimates_and_conversion` | `sales()->estimatesAndConversion() / estimatesAndConversionWithQuery()` | `mixed` | subscriber | TESTED |
| sales | GET `/sales/expertise_revenue` | `sales()->revenueBySpecialty() / revenueBySpecialtyWithQuery()` | `mixed` | subscriber | TESTED |
| user | GET `/security/list_users` | `users()->list()` | `list<User>` | subscriber | TESTED |

## Domain guides

- **analytics** — [`docs/resources/analytics.md`](resources/analytics.md)
- **appointment** — [`docs/resources/appointments.md`](resources/appointments.md)
- **business** — [`docs/resources/businesses.md`](resources/businesses.md)
- **crm** — [`docs/resources/crm.md`](resources/crm.md)
- **estimate** — [`docs/resources/estimates.md`](resources/estimates.md)
- **file** — [`docs/resources/files.md`](resources/files.md)
- **financial** — [`docs/resources/financial.md`](resources/financial.md)
- **group** — [`docs/resources/groups.md`](resources/groups.md)
- **migration** — [`docs/resources/migrations.md`](resources/migrations.md)
- **operational** — [`docs/resources/operational.md`](resources/operational.md)
- **patient** — [`docs/resources/patients.md`](resources/patients.md)
- **payment** — [`docs/resources/payments.md`](resources/payments.md)
- **procedure** — [`docs/resources/procedures.md`](resources/procedures.md)
- **product** — [`docs/resources/products.md`](resources/products.md)
- **professional** — [`docs/resources/professionals.md`](resources/professionals.md)
- **sales** — [`docs/resources/sales.md`](resources/sales.md)
- **user** — [`docs/resources/users.md`](resources/users.md)

## Important boundaries

- Internal/direct appointment booking and public `code_link` scheduling are separate flows.
- Numeric Clinicorp entity IDs are normalized at the wire boundary only for confirmed entity-ID fields; documents, phones, `code_link` and leading-zero identifiers are not blanket-cast.
- HTTP 200 does not by itself prove a direct appointment was created; `appointments()->create()` must return a non-null appointment ID before callers treat the write as successful.
- Write operations are not automatically retried without proven idempotency.
- Unknown upstream fields on typed responses remain available in `raw` where the DTO supports it.

See [`api-coverage.md`](api-coverage.md) for the evidence ledger and [`upstream-observations.md`](upstream-observations.md) for confirmed quirks.
