# Authentication

## Confirmed contract

Clinicorp currently authenticates public REST calls with **HTTP Basic Authentication**:

- username: Clinicorp **API Username**;
- password: Clinicorp **API Token**.

The SDK serializes:

```http
Authorization: Basic base64(API_USERNAME:API_TOKEN)
```

These are API credentials, not necessarily the human Clinicorp dashboard login/password.

There is no token-exchange or OAuth flow in the SDK because the observed public API contract is direct HTTP Basic authentication.

## Subscriber ID is account context, not a credential

Many Clinicorp operations additionally require `subscriber_id`. The SDK stores that separately in `Credentials` and injects it only on routes whose current contract includes subscriber context.

Do not confuse it with clinic/business ID, patient ID, professional ID, public scheduling `code_link`, or API token.

Clinicorp does not currently expose a universally proven "give me my own Subscriber ID" discovery route in this package's live evidence. Use a value from a trusted Clinicorp/account source or an existing working integration, then validate it with a read-only subscriber-scoped call such as:

```php
$clinicorp->businesses()->list();
```

Do **not** automatically take the first value returned by `groups()->subscribers()`: controlled evidence shows `/group/list_subscribers` behaves like franchise/group-unit discovery and may legitimately return an empty list for a normal account.

## Plain PHP

```php
use Kelver\Clinicorp\ClinicorpClient;

$clinicorp = ClinicorpClient::make(
    username: getenv('CLINICORP_USERNAME'),
    token: getenv('CLINICORP_TOKEN'),
    subscriberId: getenv('CLINICORP_SUBSCRIBER_ID') ?: null,
);
```

Do not hard-code credentials in source.

## Laravel

The optional Laravel bridge reads:

```dotenv
CLINICORP_USERNAME=
CLINICORP_TOKEN=
CLINICORP_SUBSCRIBER_ID=
CLINICORP_BASE_URL=https://api.clinicorp.com/rest/v1
CLINICORP_TIMEOUT=15
CLINICORP_USER_AGENT=my-app/1.0 clinicorp-php
```

A blank/whitespace Laravel `CLINICORP_SUBSCRIBER_ID` is normalized to `null`. Application code should normally inject the package `ClinicorpClient` rather than rebuilding credentials from `getenv()`.

## Per-subscriber client

```php
$subscriberClient = $clinicorp->forSubscriber($subscriberId);
```

This returns a new client with the same transport/options and different subscriber context. Do not guess the ID; validate account context before writes.

## Route-specific subscriber behavior

Subscriber context is **not** added to every endpoint automatically. Current examples:

- `businesses()->list()` includes `subscriber_id`;
- `professionals()->list()` does not;
- internal `/business/list_available_times` currently does not;
- direct `/appointment/create_appointment_by_api` currently does not;
- patient creation includes it in the payload;
- public scheduling reads use it alongside `code_link`.

Do not "clean up" Resource serializers by globally injecting subscriber context.

## Security

Never log or commit API username/token, Authorization headers, real Subscriber IDs in fixtures/examples, or real patient/contact/document data. The SDK marks high-risk parameters with `#[SensitiveParameter]` and redacts retained API error payloads.

See [`api-coverage.md`](api-coverage.md) and [`upstream-observations.md`](upstream-observations.md).
