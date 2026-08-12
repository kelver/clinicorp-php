# Versioning

This package follows [Semantic Versioning](https://semver.org/) for its public PHP API.

## Pre-1.0

While the package is `0.x`/pre-v1, contracts may still evolve as upstream evidence improves. Changes should nevertheless remain deliberate, documented and tested; consumers deploying pre-v1 should pin a reviewed commit/tag rather than assuming `dev-main` is immutable.

## What counts as public API

Public compatibility includes, at minimum:

- `ClinicorpClient` stable methods;
- stable Resource methods and their parameter order/names/defaults;
- public DTO constructors/properties/methods;
- exception hierarchy and exposed safe metadata;
- Laravel ServiceProvider/container/Facade integration that is explicitly documented;
- documented return types and raw/typed boundaries.

The repository keeps machine-readable public/type fingerprints so accidental drift is detected by `composer check`.

## Patch releases

Patch releases may include:

- bug fixes that restore the documented contract;
- safer redaction/validation that does not reject previously valid documented input;
- tolerant response parsing for additional upstream aliases;
- documentation/tests;
- internal refactoring with unchanged public behavior.

## Minor releases

Minor releases may add backward-compatible capabilities such as:

- new Resources/endpoints confirmed against the public upstream API;
- new DTO fields with compatible defaults;
- additive helper/query-object methods;
- typed response promotion where the previous contract was `mixed`, when introduced with a deliberate compatibility strategy.

## Major releases

A major release is required for incompatible stable public changes such as:

- removing/renaming stable methods;
- changing required parameters or their meaning;
- replacing a stable return type incompatibly;
- changing exception categories callers are documented to depend on;
- silently changing endpoint/query/body semantics for previously valid calls.

Before v1, equivalent breaking changes still require explicit changelog documentation and migration guidance.

## Deferred compatibility domains

CRM, migration, payment and sales are currently deferred/experimental compatibility surfaces. Existing methods remain guarded against accidental breakage, but they are not promoted as part of the stable v1 core until the scope policy changes.

See [`v1-scope.md`](v1-scope.md).

## Upstream changes

Clinicorp can evolve independently of this package. A newly observed upstream behavior does not automatically become permanent SDK contract.

When upstream changes:

1. verify against current official public documentation and controlled evidence;
2. isolate quirks at the Resource/DTO boundary;
3. update deterministic tests and coverage;
4. document the evidence;
5. evaluate public API/SemVer impact.

Never invent compatibility behavior simply to hide an upstream ambiguity.
