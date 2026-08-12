# Agent route catalog

This is the deterministic intent → SDK/upstream catalog for autonomous integration work. Use the SDK method first; raw HTTP is an escape hatch, not the default.

Rules:

1. Never invent endpoints, fields, enums, pagination or clinical semantics.
2. Preserve endpoint-specific subscriber behavior; do not normalize all routes to one auth/query shape.
3. Treat `mixed` returns as unstable upstream shapes until documented evidence supports typing.
4. Never infer patient identity from name alone.
5. Never treat HTTP 200 direct-booking responses as success without a returned appointment ID.
6. Do not retry writes automatically without proven idempotency.

## Route catalog

| Route key | SDK surface | Return | Context | Evidence |
|---|---|---|---|---|
| `GET /analytics/list_results` | `analytics()->results()` | `mixed` | subscriber | TESTED |
| `POST /appointment/cancel_appointment` | `appointments()->cancel()` | `AppointmentMutationResult` | subscriber | TESTED |
| `GET /appointment/change_status` | `appointments()->changeStatus()` | `AppointmentMutationResult` | auth only | TESTED |
| `POST /appointment/confirm_appointment` | `appointments()->confirm()` | `AppointmentMutationResult` | subscriber | TESTED |
| `POST /appointment/create_appointment_by_api` | `appointments()->create()` | `Appointment` | auth only/current payload | TESTED; partial live behavior |
| `POST /appointment/create_online_scheduling` | `appointments()->createOnlineScheduling()` | `OnlineSchedulingResult` | auth only/current payload | TESTED |
| `GET /appointment/get_appointment` | `appointments()->get()` | `Appointment` | subscriber + code_link | TESTED |
| `GET /appointment/get_avaliable_days` | `appointments()->availableDays()` | `mixed` | subscriber | TESTED |
| `GET /appointment/get_avaliable_times_calendar` | `appointments()->onlineAvailableTimes()` | `mixed` | subscriber | TESTED |
| `GET /appointment/list_info` | `appointments()->info()` | `mixed` | subscriber | TESTED |
| `GET /appointment/list` | `appointments()->list()` | `AppointmentCollection` | subscriber | TESTED |
| `GET /appointment/list_categories` | `appointments()->categories()` | `list<AppointmentCategory>` | auth only | TESTED |
| `GET /appointment/schedule_occupation` | `appointments()->occupation()` | `ScheduleOccupationCollection` | subscriber | TESTED |
| `GET /appointment/status_list` | `appointments()->statuses()` | `list<AppointmentStatus>` | subscriber | TESTED |
| `GET /business/list_available_times` | `businesses()->availableTimes() / appointments()->availableTimes()` | `mixed` | auth only | TESTED |
| `GET /business/list_chairs` | `businesses()->chairs()` | `mixed` | subscriber | TESTED |
| `GET /business/list` | `businesses()->list()` | `list<Business>` | subscriber | LIVE_VERIFIED |
| `POST /crm/add_leads` | `crm()->addLead()` | `mixed` | subscriber | TESTED |
| `GET /crm/list_active_campaigns` | `crm()->activeCampaigns()` | `mixed` | subscriber | TESTED |
| `GET /estimates/get` | `estimates()->get()` | `mixed` | subscriber | TESTED |
| `GET /estimates/list` | `estimates()->list()` | `mixed` | subscriber | TESTED |
| `POST /file/upload` | `files()->upload()` | `mixed` | auth only/current payload | TESTED |
| `GET /financial/average_installments` | `financial()->averageInstallments()` | `mixed` | subscriber | TESTED |
| `GET /financial/list_cash_flow` | `financial()->cashFlow()` | `mixed` | subscriber | TESTED |
| `GET /financial/list_invoices` | `financial()->invoices()` | `mixed` | subscriber | TESTED |
| `GET /financial/list_payments` | `financial()->payments()` | `mixed` | subscriber | TESTED |
| `GET /financial/list_receipt` | `financial()->receipts()` | `mixed` | subscriber | TESTED |
| `GET /financial/list_summary` | `financial()->summary()` | `mixed` | subscriber | TESTED |
| `GET /group/list_subscribers_clinics` | `groups()->subscribersWithClinics()` | `mixed` | auth only | TESTED |
| `GET /group/list_subscribers` | `groups()->subscribers()` | `mixed` | auth only | LIVE_VERIFIED |
| `POST /migration/connection` | `migrations()->createFromConnection()` | `mixed` | subscriber in payload | TESTED |
| `POST /migration/file` | `migrations()->createFromFile()` | `mixed` | subscriber in payload | TESTED |
| `POST /migration/file/upload` | `migrations()->uploadUrl() / getUploadUrl()` | `mixed` | subscriber in payload | TESTED |
| `GET /operational/list_misses_goals` | `operational()->missGoals()` | `mixed` | subscriber | TESTED |
| `GET /operational/list_sales_goals` | `operational()->salesGoals()` | `mixed` | subscriber | TESTED |
| `POST /patient/create` | `patients()->create()` | `Patient` | subscriber in payload | TESTED |
| `GET /patient/get` | `patients()->get() / patients()->search()` | `Patient / mixed` | subscriber | TESTED |
| `GET /patient/birthdays` | `patients()->birthdays()` | `list<Patient>` | subscriber | TESTED |
| `GET /patient/list_estimates` | `patients()->estimateTotals()` | `mixed` | subscriber | TESTED |
| `GET /patient/list_appointments` | `patients()->appointments()` | `AppointmentCollection` | auth only | TESTED |
| `GET /payment/list_reconcile_claim` | `payments()->healthInsuranceClaims() / healthInsuranceClaimsWithQuery()` | `mixed` | subscriber | TESTED |
| `GET /payment/list` | `payments()->list() / listWithQuery()` | `mixed` | subscriber | TESTED |
| `GET /procedures/list` | `procedures()->list()` | `list<Procedure>` | auth only | TESTED |
| `GET /procedures/list_specialties` | `procedures()->specialties()` | `list<Specialty>` | subscriber | TESTED |
| `POST /products/orders` | `products()->createOrder()` | `mixed` | auth only/current payload | TESTED |
| `GET /professional/list_all_professionals` | `professionals()->list()` | `list<Professional>` | auth only | LIVE_VERIFIED |
| `GET /sales/estimates_and_conversion` | `sales()->estimatesAndConversion() / estimatesAndConversionWithQuery()` | `mixed` | subscriber | TESTED |
| `GET /sales/expertise_revenue` | `sales()->revenueBySpecialty() / revenueBySpecialtyWithQuery()` | `mixed` | subscriber | TESTED |
| `GET /security/list_users` | `users()->list()` | `list<User>` | subscriber | TESTED |

## Decision shortcuts

- Book internally: clinics → professionals → `appointments()->availableTimes()` → `appointments()->create()` → verify ID/list.
- Public booking: use Clinicorp `code_link` with `availableDays()`, `onlineAvailableTimes()` and `createOnlineScheduling()`.
- Resolve patient identity: prefer a known patient ID; otherwise use `patients()->search()` conservatively and keep the raw response boundary.
- Exact endpoint details and DTO examples live in [`../api-reference.md`](../api-reference.md) and [`../resources/`](../resources/).

Before depending on a raw response, check [`../api-coverage.md`](../api-coverage.md) and [`../upstream-observations.md`](../upstream-observations.md).
