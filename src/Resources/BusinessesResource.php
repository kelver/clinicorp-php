<?php

declare(strict_types=1);

namespace Kelver\Clinicorp\Resources;

use Kelver\Clinicorp\DTO\Appointment\AvailableTimesQuery;
use Kelver\Clinicorp\DTO\Business\Business;
use Kelver\Clinicorp\Support\Identifier;
use Kelver\Clinicorp\Support\Payload;

final class BusinessesResource extends AbstractResource
{
    /** @return list<Business> */
    public function list(): array
    {
        $payload = $this->client->request(
            'GET',
            '/business/list',
            query: ['subscriber_id' => $this->subscriberId()],
        );

        return array_map(
            static fn (array $item): Business => Business::fromArray($item),
            Payload::records($payload),
        );
    }

    /**
     * Raw until the chair response schema is observed live.
     */
    public function chairs(#[\SensitiveParameter] int|string $clinicId): mixed
    {
        self::assertIdentifier($clinicId, 'Clinic ID');

        return $this->client->request(
            'GET',
            '/business/list_chairs',
            query: [
                'subscriber_id' => $this->subscriberId(),
                'Clinic_BusinessId' => Identifier::forApi($clinicId),
            ],
        );
    }

    /**
     * Direct internal-calendar availability. Recent 2026 contract evidence
     * omits subscriber_id for this endpoint.
     */
    public function availableTimes(AvailableTimesQuery $query): mixed
    {
        return $this->client->request(
            'GET',
            '/business/list_available_times',
            query: $query->toQuery(),
        );
    }
}
