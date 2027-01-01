# Agent notes

Unofficial PHP SDK for Clinicorp. The official OpenAPI document is the source of truth.

- What changed last: [CHANGELOG.md](CHANGELOG.md), newest entry first. Report it when asked what was updated.
- Reviewing a project that consumes this package: [docs/consumer-review-prompt.md](docs/consumer-review-prompt.md).
- Pipeline and rules: [docs/architecture.md](docs/architecture.md).

## Working here

- Do not edit generated files in `src/{Resources,Responses,Requests,Enums}` or `docs/api-reference.md`. Change `resources/sdk-map.php` or the generator, then `composer generate`.
- `composer official-check` shows whether Clinicorp changed the API.
- Read operation and field descriptions too: dynamic keys and text-only constraints are not in the schema.
- `composer check` must pass. Record user-visible changes in the changelog.
- Never commit credentials, real identifiers or patient data.
