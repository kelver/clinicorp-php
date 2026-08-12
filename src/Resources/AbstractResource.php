<?php

declare(strict_types=1);

namespace Kelver\Clinicorp\Resources;

use Kelver\Clinicorp\ClinicorpClient;
use Kelver\Clinicorp\Support\Identifier;

abstract class AbstractResource
{
    public function __construct(protected readonly ClinicorpClient $client) {}

    protected function subscriberId(): string
    {
        return $this->client->credentials()->requireSubscriberId();
    }

    protected static function assertIdentifier(int|string $value, string $field): void
    {
        Identifier::required($value, $field);
    }
}
