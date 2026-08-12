<?php

declare(strict_types=1);

namespace Kelver\Clinicorp\DTO\Appointment;

use Kelver\Clinicorp\Support\Payload;

final readonly class OnlineSchedulingResult
{
    /** @param array<string, mixed> $raw */
    public function __construct(
        public ?int $id,
        public ?string $status,
        public array $raw,
    ) {}

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self(
            id: Payload::nullableInt(Payload::first($data, 'id', 'Id', 'AppointmentId')),
            status: Payload::nullableString(Payload::first($data, 'Status', 'status')),
            raw: $data,
        );
    }
}
