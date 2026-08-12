# V1 scope

`v1.0.0` stabilizes the part of the Clinicorp public REST API that is broadly useful for normal application integrations. The package keeps a wider observed inventory for compatibility and future expansion, but lower-priority domains do not block v1.

Machine-readable policy: `resources/v1-scope.json`.

## V1 core: 13 domains / 40 operations

- `analytics`
- `appointment`
- `business`
- `estimate`
- `file`
- `financial`
- `group`
- `operational`
- `patient`
- `procedure`
- `product`
- `professional`
- `user`

## Deferred: 4 domains / 9 operations

- `crm`
- `migration`
- `payment`
- `sales`

Existing SDK methods for these domains remain available for compatibility. They may receive additive validation/query-object hardening but are not part of the initial stable core unless a real consumer promotes them.

The `ClinicorpClient` accessors for these four Resources are marked experimental. The Laravel Facade advertises only the 13 stable v1 Resources in IDE annotations while keeping client compatibility methods available.

## Not part of the public SDK contract

Internal Clinicorp web-application/UI routes are not automatically SDK scope. They become eligible only when the official public API documentation independently confirms them.

## Promotion rule

A deferred domain can move into stable scope only after real consumer need, official public-contract reconciliation, deterministic/live evidence, synchronized docs/coverage and SemVer review.
