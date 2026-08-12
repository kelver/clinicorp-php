<?php

declare(strict_types=1);

namespace Kelver\Clinicorp\DTO\Procedure;

use Kelver\Clinicorp\Support\Payload;

final readonly class Procedure
{
    /** @param array<string, mixed> $raw */
    public function __construct(
        public int|string|null $id,
        public ?string $name,
        public ?string $description,
        public array $raw,
    ) {}

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self(
            id: Payload::nullableIdentifier(Payload::first($data, 'id', 'Id', '_id', 'ProcedureId', 'ProcedureID')),
            name: Payload::nullableString(Payload::first($data, 'ProcedureName', 'Name', 'name', 'Description')),
            description: Payload::nullableString(Payload::first($data, 'Description', 'description')),
            raw: $data,
        );
    }
}
