<?php

declare(strict_types=1);

namespace Kelver\Clinicorp\Resources;

use Kelver\Clinicorp\DTO\Procedure\Procedure;
use Kelver\Clinicorp\DTO\Procedure\Specialty;
use Kelver\Clinicorp\Support\Payload;

final class ProceduresResource extends AbstractResource
{
    /**
     * Clinicorp's current procedure list contract is account-authenticated and
     * does not take subscriber_id or clinic filters.
     *
     * @return list<Procedure>
     */
    public function list(): array
    {
        $payload = $this->client->request('GET', '/procedures/list');

        return array_map(
            static fn (array $item): Procedure => Procedure::fromArray($item),
            Payload::records($payload),
        );
    }

    /** @return list<Specialty> */
    public function specialties(): array
    {
        $payload = $this->client->request(
            'GET',
            '/procedures/list_specialties',
            query: ['subscriber_id' => $this->subscriberId()],
        );

        return array_map(
            static fn (array $item): Specialty => Specialty::fromArray($item),
            Payload::records($payload),
        );
    }
}
