<?php

declare(strict_types=1);

namespace Kelver\Clinicorp\Resources;

use Kelver\Clinicorp\DTO\CRM\CreateLeadData;

final class CrmResource extends AbstractResource
{
    public function addLead(#[\SensitiveParameter] CreateLeadData $data): mixed
    {
        return $this->client->request('POST', '/crm/add_leads', json: $data->toPayload($this->subscriberId()));
    }

    public function activeCampaigns(): mixed
    {
        return $this->client->request('GET', '/crm/list_active_campaigns', query: [
            'subscriber_id' => $this->subscriberId(),
        ]);
    }
}
