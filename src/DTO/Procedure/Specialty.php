<?php

declare(strict_types=1);

namespace Kelver\Clinicorp\DTO\Procedure;

use Kelver\Clinicorp\Support\Payload;

final readonly class Specialty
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
        return new self(
            id: Payload::nullableIdentifier(Payload::first($data, 'id', 'Id', '_id', 'SpecialtyId', 'ExpertiseId')),
            name: Payload::nullableString(Payload::first($data, 'Description', 'Name', 'name', 'Expertise')),
            raw: $data,
        );
    }
}
