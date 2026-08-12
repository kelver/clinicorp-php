<?php

declare(strict_types=1);

namespace Kelver\Clinicorp\Resources;

final class GroupsResource extends AbstractResource
{
    /** @return mixed */
    public function subscribers(): mixed
    {
        return $this->client->request('GET', '/group/list_subscribers');
    }

    /** @return mixed */
    public function subscribersWithClinics(): mixed
    {
        return $this->client->request('GET', '/group/list_subscribers_clinics');
    }
}
