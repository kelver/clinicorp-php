<?php

declare(strict_types=1);

namespace Kelver\Clinicorp\Resources;

use Kelver\Clinicorp\DTO\User\User;
use Kelver\Clinicorp\Support\Payload;

final class UsersResource extends AbstractResource
{
    /** @return list<User> */
    public function list(): array
    {
        $payload = $this->client->request(
            'GET',
            '/security/list_users',
            query: ['subscriber_id' => $this->subscriberId()],
        );

        return array_map(
            static fn (array $item): User => User::fromArray($item),
            Payload::records($payload),
        );
    }
}
