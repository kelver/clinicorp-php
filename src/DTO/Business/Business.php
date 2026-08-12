<?php

declare(strict_types=1);

namespace Kelver\Clinicorp\DTO\Business;

use Kelver\Clinicorp\Support\Payload;

final readonly class Business
{
    /** @param array<string, mixed> $raw */
    public function __construct(
        public ?int $id,
        public ?string $name,
        public ?string $status,
        public array $raw,
    ) {}

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self(
            id: Payload::nullableInt(Payload::first($data, 'BusinessId', 'businessId', 'Clinic_BusinessId', 'id', 'Id')),
            name: Payload::nullableString(Payload::first($data, 'Name', 'name', 'BusinessName', 'ClinicName')),
            status: Payload::nullableString(Payload::first($data, 'Status', 'status')),
            raw: $data,
        );
    }
}
