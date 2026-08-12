# Documentation

This is the public documentation map for `kelver/clinicorp-php`.

## Start here

- [`../README.md`](../README.md) — installation, quickstart and package overview.
- [`integration-guide.md`](integration-guide.md) — end-to-end integration workflow.
- [`api-reference.md`](api-reference.md) — all 49 observed Clinicorp operations mapped to SDK methods.
- [`appointment-flow.md`](appointment-flow.md) — internal/direct vs public scheduling.

## Core concepts

- [`architecture.md`](architecture.md) — package architecture and contract boundaries.
- [`authentication.md`](authentication.md) — HTTP Basic credentials and Subscriber ID context.
- [`error-handling.md`](error-handling.md) — stable exceptions, safe metadata and retry posture.
- [`laravel.md`](laravel.md) — optional Laravel 12+ adapter.
- [`versioning.md`](versioning.md) — SemVer and public API compatibility.
- [`v1-scope.md`](v1-scope.md) — stable/deferred domain classification.

## API evidence

- [`api-coverage.md`](api-coverage.md) — endpoint → SDK → deterministic/live state.
- [`upstream-observations.md`](upstream-observations.md) — confirmed quirks and unresolved upstream ambiguity.
- [`resources/`](resources/) — one guide per Resource/domain.

## Coding agents

- [`agent/integration-playbook.md`](agent/integration-playbook.md) — safe consumer integration workflow.
- [`agent/route-catalog.md`](agent/route-catalog.md) — deterministic intent → SDK/upstream operation catalog.

Agent documentation in this public repository is intentionally about **using and integrating the SDK**. Private project planning, release ledgers and internal product roadmaps are not part of the package documentation.

## Project policies

- [`../SECURITY.md`](../SECURITY.md) — reporting and privacy/security expectations.
- [`../CHANGELOG.md`](../CHANGELOG.md) — public package changes.
- [`../LICENSE`](../LICENSE) — MIT license.
