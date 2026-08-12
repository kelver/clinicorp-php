# CRM

`crm()` is a **deferred compatibility Resource**. It exists so already-published SDK behavior is not removed, but CRM is outside the current v1 core release-blocker set.

## Methods

| SDK method | Upstream operation | Input | Return | Context |
|---|---|---|---|---|
| `crm()->addLead($data)` | `POST /crm/add_leads` | `CreateLeadData` | `mixed` | subscriber in payload |
| `crm()->activeCampaigns()` | `GET /crm/list_active_campaigns` | none | `mixed` | subscriber query |

```php
use Kelver\Clinicorp\DTO\CRM\CreateLeadData;

$result = $clinicorp->crm()->addLead(
    new CreateLeadData(
        name: 'Pessoa Sintética',
        email: 'synthetic@example.test',
        phone: '+55 21 90000-0000',
        boardName: 'Lead Board',
        notes: 'Synthetic integration example',
        campaignId: $campaignId,
    )
);
```

`name` is required. The configured subscriber context is sent as `subscriber_id`.

Both responses intentionally remain raw because a stable live response schema has not yet been established. Do not infer campaign enums, board semantics, status values or pagination from method names.

`CreateLeadData` retains its historical exact-empty-string serialization behavior for backward compatibility; stricter behavior must be introduced additively.

`addLead()` is a write and is not automatically retried because an ambiguous retry could duplicate a lead.

See [`../v1-scope.md`](../v1-scope.md), [`../api-reference.md`](../api-reference.md) and [`../api-coverage.md`](../api-coverage.md).
