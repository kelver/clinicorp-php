<?php

declare(strict_types=1);

namespace Kelver\Clinicorp\DTO\Professional;

use Kelver\Clinicorp\Support\Payload;

final readonly class Professional
{
    /** @param array<string, mixed> $raw */
    public function __construct(
        public ?int $id,
        public ?string $name,
        public ?string $cpf,
        public array $raw,
    ) {}

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self(
            id: Payload::nullableInt(Payload::first(
                $data,
                'id', 'Id', 'PersonId', 'ProfessionalId', 'Professional_PersonId',
                'ProfessionalPersonId', 'Dentist_PersonId', 'DentistId', 'UserId'
            )),
            name: Payload::nullableString(Payload::first(
                $data,
                'name', 'Name', 'FullName', 'Full_Name', 'PersonName', 'ProfessionalName', 'Dentist_FullName'
            )),
            cpf: Payload::nullableString(Payload::first($data, 'cpf', 'CPF', 'OtherDocumentId')),
            raw: $data,
        );
    }
}
