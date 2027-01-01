<?php

declare(strict_types=1);

namespace Kelver\Clinicorp\Resources;

use Kelver\Clinicorp\ClinicorpClient;

abstract class AbstractResource
{
    public function __construct(protected readonly ClinicorpClient $client) {}

    protected function subscriberId(): string
    {
        return $this->client->credentials()->requireSubscriberId();
    }

    protected function optionalSubscriberId(): ?string
    {
        return $this->client->credentials()->subscriberId;
    }
}
