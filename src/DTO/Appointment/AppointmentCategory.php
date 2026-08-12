<?php

declare(strict_types=1);

namespace Kelver\Clinicorp\DTO\Appointment;

use Kelver\Clinicorp\Support\Payload;

final readonly class AppointmentCategory
{
    /** @param array<string, mixed> $raw */
    public function __construct(
        public int|string|null $id,
        public ?string $description,
        public ?string $color,
        public array $raw,
    ) {}

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        $id = Payload::first($data, 'id', 'Id', 'CategoryId', 'category_id', 'value');

        return new self(
            id: is_int($id) || is_string($id) ? $id : (is_numeric($id) ? (string) $id : null),
            description: Payload::nullableString(Payload::first($data, 'Description', 'description', 'Name', 'name', 'label')),
            color: Payload::nullableString(Payload::first($data, 'Color', 'color', 'CategoryColor')),
            raw: $data,
        );
    }
}
