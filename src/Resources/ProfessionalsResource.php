<?php

declare(strict_types=1);

namespace Kelver\Clinicorp\Resources;

use Kelver\Clinicorp\DTO\Professional\Professional;
use Kelver\Clinicorp\Support\Payload;

final class ProfessionalsResource extends AbstractResource
{
    /** @return list<Professional> */
    public function list(bool $fromOnlineScheduling = false): array
    {
        $query = $fromOnlineScheduling ? ['fromOnlineScheduling' => true] : [];
        $payload = $this->client->request('GET', '/professional/list_all_professionals', query: $query);

        return array_map(
            static fn (array $item): Professional => Professional::fromArray($item),
            Payload::records($payload),
        );
    }
}
