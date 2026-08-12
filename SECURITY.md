# Security policy

`kelver/clinicorp-php` handles integration credentials and may transport personal/clinical data. Security and privacy issues should be treated conservatively.

## Reporting a vulnerability

Please do **not** publish exploitable security details, real Clinicorp credentials or patient data in a public issue.

Prefer GitHub's private security-reporting / Security Advisory flow for this repository when available. If private reporting is not available, contact the maintainer through their GitHub profile before disclosing sensitive details publicly.

A useful report should include:

- affected package version/commit;
- minimal reproduction with synthetic data;
- expected vs actual behavior;
- security/privacy impact;
- whether the issue affects credentials, request signing/authentication, redaction, path/URL validation, response handling or Laravel integration.

Never include production tokens, Authorization headers, real Subscriber IDs or real patient/clinical payloads in the report.

## Secret handling

Never commit or log:

- Clinicorp API username/token;
- `Authorization` headers;
- real Subscriber IDs in fixtures/examples;
- patient names, documents, emails, phones or birth dates from production;
- clinical payload dumps/files;
- migration source-database credentials;
- signed/private file URLs containing sensitive query values.

Use application secret management/environment configuration instead of hard-coding credentials.

## SDK protections

The package currently includes:

- `#[SensitiveParameter]` on high-risk public parameters;
- validation of base URLs, raw relative endpoints and HTTP headers;
- rejection of path traversal, encoded separator/control-character tricks and embedded URL credentials;
- redaction of retained upstream error payloads;
- suppression of raw non-JSON upstream bodies from exception messages;
- separate exception categories for configuration, validation, transport, authentication, throttling and generic API errors;
- no automatic retry for writes without proven idempotency.

These controls reduce accidental exposure; consuming applications still own their own logging, storage, authorization and data-retention policies.

## Live testing

Use synthetic/anonymized data and isolated test accounts where possible.

The included `examples/live-smoke.php` starts read-only and requires explicit environment flags before performing a synthetic appointment write. Do not weaken those safeguards merely to inspect production behavior.

When documenting an upstream response, prefer value-free structural evidence (field names/types/counts) instead of storing a raw production payload.

## Supported versions

Until the first stable release, security fixes target the current development line. Once stable releases exist, supported-version policy will be recorded here and in the changelog.
