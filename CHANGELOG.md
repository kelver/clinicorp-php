# Changelog

All notable public changes to `kelver/clinicorp-php` will be documented here.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/) and the package follows Semantic Versioning for its public API.

## [Unreleased]

### Added

- Initial public SDK snapshot under the MIT license.
- Framework-agnostic PHP 8.2+ client and transport layer.
- Optional Laravel 12+ package discovery, configuration, container binding and Facade bridge.
- 17 Resources covering 49 observed Clinicorp public API operations.
- Typed request/query DTOs and conservative typed response DTOs where evidence supports them.
- Stable exception hierarchy with safe/redacted upstream metadata.
- Exact method + endpoint coverage ledger and human API reference.
- Agent integration playbook and deterministic route catalog for all observed operations.
- Public deterministic tests for request contracts, DTO serialization, privacy/redaction, HTTP invariants, Laravel bridge behavior and API-surface compatibility.
- Manual hosted PHP 8.2/8.3/8.4 CI workflow as optional compatibility verification.

### Evidence notes

- Controlled live evidence exists for HTTP Basic authentication, Subscriber ID context, clinic listing and professional listing.
- `/group/list_subscribers` has been observed returning a valid empty result for a non-franchise account.
- Real integration evidence shows Clinicorp entity-ID wire types can matter and direct appointment creation may return HTTP 200 + `PatientNameAlreadyExists` without an appointment ID.
- A fully verified direct booking create/list/cancel cycle remains separate live evidence work.

### Repository history

The public repository starts from a deliberately curated source snapshot. Earlier development history and project-management material are not reproduced here; the public history begins with the package artifacts intended for users and contributors.
