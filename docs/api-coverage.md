# API coverage

This ledger is deliberately conservative. `TESTED` means the SDK constructs and parses the observed contract under deterministic tests. It does **not** mean a real Clinicorp account has exercised the operation. `LIVE_VERIFIED` requires controlled live evidence.

Observed operation inventory: **49 operations across 17 resources**.

## v1 stabilization classification

The full observed ledger remains below, but `v1.0.0` deliberately stabilizes **13 domains / 40 operations**. `crm`, `migration`, `payment` and `sales` account for the remaining **4 domains / 9 operations** and are deferred compatibility surface. See [`v1-scope.md`](v1-scope.md).

| Classification | Domains | Operations |
|---|---|---:|
| v1 core | analytics, appointment, business, estimate, file, financial, group, operational, patient, procedure, product, professional, user | 40 |
| deferred | crm, migration, payment, sales | 9 |

Internal Clinicorp application/UI routes are not public SDK coverage merely because they can be observed elsewhere; only the public API contract is eligible.

Source metadata lives in `resources/upstream-observed-operations.json`. Clinicorp's official Swagger remains upstream authority; the current machine-readable spec has not yet been reliably reconciled by the repository probe.

| Domain | Method | Endpoint | SDK surface | State | Live |
|---|---|---|---|---|---|
| analytics | GET | `/analytics/list_results` | `analytics()->results()` | TESTED | pending |
| appointment | POST | `/appointment/cancel_appointment` | `appointments()->cancel()` | TESTED | pending |
| appointment | GET | `/appointment/change_status` | `appointments()->changeStatus()` | TESTED | pending |
| appointment | POST | `/appointment/confirm_appointment` | `appointments()->confirm()` | TESTED | pending |
| appointment | POST | `/appointment/create_appointment_by_api` | `appointments()->create()` | TESTED | partial behavior observed |
| appointment | POST | `/appointment/create_online_scheduling` | `appointments()->createOnlineScheduling()` | TESTED | pending |
| appointment | GET | `/appointment/get_appointment` | `appointments()->get()` | TESTED | pending |
| appointment | GET | `/appointment/get_avaliable_days` | `appointments()->availableDays()` | TESTED | pending |
| appointment | GET | `/appointment/get_avaliable_times_calendar` | `appointments()->onlineAvailableTimes()` | TESTED | pending |
| appointment | GET | `/appointment/list_info` | `appointments()->info()` | TESTED | pending |
| appointment | GET | `/appointment/list` | `appointments()->list()` | TESTED | pending |
| appointment | GET | `/appointment/list_categories` | `appointments()->categories()` | TESTED | pending |
| appointment | GET | `/appointment/schedule_occupation` | `appointments()->occupation()` | TESTED | pending |
| appointment | GET | `/appointment/status_list` | `appointments()->statuses()` | TESTED | pending |
| business | GET | `/business/list_available_times` | `businesses()->availableTimes() / appointments()->availableTimes()` | TESTED | pending |
| business | GET | `/business/list_chairs` | `businesses()->chairs()` | TESTED | pending |
| business | GET | `/business/list` | `businesses()->list()` | LIVE_VERIFIED | yes |
| crm | POST | `/crm/add_leads` | `crm()->addLead()` | TESTED | pending |
| crm | GET | `/crm/list_active_campaigns` | `crm()->activeCampaigns()` | TESTED | pending |
| estimate | GET | `/estimates/get` | `estimates()->get()` | TESTED | pending |
| estimate | GET | `/estimates/list` | `estimates()->list()` | TESTED | pending |
| file | POST | `/file/upload` | `files()->upload()` | TESTED | pending |
| financial | GET | `/financial/average_installments` | `financial()->averageInstallments()` | TESTED | pending |
| financial | GET | `/financial/list_cash_flow` | `financial()->cashFlow()` | TESTED | pending |
| financial | GET | `/financial/list_invoices` | `financial()->invoices()` | TESTED | pending |
| financial | GET | `/financial/list_payments` | `financial()->payments()` | TESTED | pending |
| financial | GET | `/financial/list_receipt` | `financial()->receipts()` | TESTED | pending |
| financial | GET | `/financial/list_summary` | `financial()->summary()` | TESTED | pending |
| group | GET | `/group/list_subscribers_clinics` | `groups()->subscribersWithClinics()` | TESTED | pending |
| group | GET | `/group/list_subscribers` | `groups()->subscribers()` | LIVE_VERIFIED | yes; empty non-franchise result observed |
| migration | POST | `/migration/connection` | `migrations()->createFromConnection()` | TESTED | pending |
| migration | POST | `/migration/file` | `migrations()->createFromFile()` | TESTED | pending |
| migration | POST | `/migration/file/upload` | `migrations()->uploadUrl() / getUploadUrl()` | TESTED | pending |
| operational | GET | `/operational/list_misses_goals` | `operational()->missGoals()` | TESTED | pending |
| operational | GET | `/operational/list_sales_goals` | `operational()->salesGoals()` | TESTED | pending |
| patient | POST | `/patient/create` | `patients()->create()` | TESTED | pending |
| patient | GET | `/patient/get` | `patients()->get() / patients()->search()` | TESTED | pending |
| patient | GET | `/patient/birthdays` | `patients()->birthdays()` | TESTED | pending |
| patient | GET | `/patient/list_estimates` | `patients()->estimateTotals()` | TESTED | pending |
| patient | GET | `/patient/list_appointments` | `patients()->appointments()` | TESTED | pending |
| payment | GET | `/payment/list_reconcile_claim` | `payments()->healthInsuranceClaims() / healthInsuranceClaimsWithQuery()` | TESTED | pending |
| payment | GET | `/payment/list` | `payments()->list() / listWithQuery()` | TESTED | pending |
| procedure | GET | `/procedures/list` | `procedures()->list()` | TESTED | pending |
| procedure | GET | `/procedures/list_specialties` | `procedures()->specialties()` | TESTED | pending |
| product | POST | `/products/orders` | `products()->createOrder()` | TESTED | pending |
| professional | GET | `/professional/list_all_professionals` | `professionals()->list()` | LIVE_VERIFIED | yes |
| sales | GET | `/sales/estimates_and_conversion` | `sales()->estimatesAndConversion() / estimatesAndConversionWithQuery()` | TESTED | pending |
| sales | GET | `/sales/expertise_revenue` | `sales()->revenueBySpecialty() / revenueBySpecialtyWithQuery()` | TESTED | pending |
| user | GET | `/security/list_users` | `users()->list()` | TESTED | pending |

## Authentication evidence

A controlled account has verified HTTP Basic authentication, configured Subscriber ID context, `businesses()->list()`, `professionals()->list()` and the successful empty non-franchise `/group/list_subscribers` behavior.

## Partial live booking evidence

A real consuming application established two upstream behaviors:

- Clinicorp numeric entity IDs may need native integer wire types; equivalent numeric strings were rejected while integers were accepted;
- HTTP 200 can return `PatientNameAlreadyExists` without an appointment ID.

This is valuable live behavior evidence, but it does not prove a successful booking. The remaining critical chain is:

`auth + subscriber -> clinics -> professionals -> availability -> create with returned ID -> list/verify -> cancel/cleanup`

## Promotion rule

No unverified operation is treated as complete merely because deterministic tests exist. Promotion requires implementation, contract tests, current docs and controlled live verification against the official API.
