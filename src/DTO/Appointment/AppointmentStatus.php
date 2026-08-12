<?php

declare(strict_types=1);

namespace Kelver\Clinicorp\DTO\Appointment;

use Kelver\Clinicorp\Support\Payload;

final readonly class AppointmentStatus
{
    /** @param array<string, mixed> $raw */
    public function __construct(
        public int|string|null $id,
        public ?string $name,
        public array $raw,
    ) {}

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        $id = Payload::first($data, 'id', 'Id', 'StatusId', 'status_id', 'value');

        return new self(
            id: is_int($id) || is_string($id) ? $id : (is_numeric($id) ? (string) $id : null),
            name: Payload::nullableString(Payload::first($data, 'name', 'Name', 'Status', 'Description', 'description', 'label')),
            raw: $data,
        );
    }
}
