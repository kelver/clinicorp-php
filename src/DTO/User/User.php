<?php

declare(strict_types=1);

namespace Kelver\Clinicorp\DTO\User;

use Kelver\Clinicorp\Support\Payload;

final readonly class User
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
            id: Payload::nullableIdentifier(Payload::first(
                $data,
                'id', 'Id', 'UserId', 'PersonId', 'Professional_PersonId',
                'ProfessionalPersonId', 'ProfessionalId', 'Dentist_PersonId', 'DentistId'
            )),
            name: Payload::nullableString(Payload::first(
                $data,
                'FullName', 'Full_Name', 'Name', 'name', 'PersonName', 'ProfessionalName', 'Dentist_FullName'
            )),
            raw: $data,
        );
    }
}
