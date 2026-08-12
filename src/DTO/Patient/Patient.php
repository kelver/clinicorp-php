<?php

declare(strict_types=1);

namespace Kelver\Clinicorp\DTO\Patient;

use Kelver\Clinicorp\Support\Payload;

final readonly class Patient
{
    /** @param array<string, mixed> $raw */
    public function __construct(
        public ?int $id,
        public ?string $name,
        public ?string $email,
        public ?string $phone,
        public ?string $document,
        public ?string $status,
        public ?string $birthDate,
        public ?int $age,
        public array $raw,
    ) {}

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self(
            id: Payload::nullableInt(Payload::first($data, 'PatientId', 'PatientID', 'id', 'Id', 'PersonId')),
            name: Payload::nullableString(Payload::first($data, 'Name', 'PatientName', 'name')),
            email: Payload::nullableString(Payload::first($data, 'Email', 'email')),
            phone: Payload::nullableString(Payload::first($data, 'MobilePhone', 'Phone', 'mobilePhone', 'phone')),
            document: Payload::nullableString(Payload::first($data, 'OtherDocumentId', 'CPF', 'Document')),
            status: Payload::nullableString(Payload::first($data, 'Status', 'status')),
            birthDate: Payload::nullableString(Payload::first($data, 'BirthDate', 'birthDate')),
            age: Payload::nullableInt(Payload::first($data, 'Age', 'age')),
            raw: $data,
        );
    }
}
