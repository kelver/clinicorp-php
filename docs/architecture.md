# Architecture

The official OpenAPI document is the single source of truth.

```text
api.clinicorp.com/api-docs  --composer official-sync-->  resources/official-contract.json
official-contract.json + resources/sdk-map.php  --composer generate-->  src/{Resources,Responses,Requests,Enums}, docs/api-reference.md
```

- `official-contract.json` holds structure only: operations, inputs, types, requiredness, enums and response fields.
- `sdk-map.php` holds PHP naming, plus the few documented exceptions (ignored inputs, response fields whose declared type contradicts their content).
- Generated files carry a header and are not edited by hand.
- `tests/contract.php` checks the SDK against the contract independently of the generator.

Handwritten code is the client, transport, exceptions, and `Support/` (wire serialization and hydration).

## When Clinicorp changes the API

```bash
composer official-check   # reports which operations changed (needs network)
composer official-sync
composer generate         # fails until new operations or nested objects are named in sdk-map.php
composer check
```

Routes seen only in Clinicorp's web application are not part of the SDK.
