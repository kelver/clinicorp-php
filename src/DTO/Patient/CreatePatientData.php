<?php

declare(strict_types=1);

namespace Kelver\Clinicorp\DTO\Patient;

use DateTimeInterface;
use Kelver\Clinicorp\Exceptions\ValidationException;
use Kelver\Clinicorp\Support\Date;

final readonly class CreatePatientData
{
    public function __construct(
        #[\SensitiveParameter] public string $name,
        #[\SensitiveParameter] public ?string $email = null,
        #[\SensitiveParameter] public ?string $phone = null,
        #[\SensitiveParameter] public DateTimeInterface|string|null $birthDate = null,
        #[\SensitiveParameter] public ?string $document = null,
        #[\SensitiveParameter] public ?string $documentId = null,
        #[\SensitiveParameter] public ?string $notes = null,
        #[\SensitiveParameter] public ?string $sex = null,
        public bool $ignoreSameDocument = false,
        public bool $ignoreSameName = false,
    ) {
        if (trim($this->name) === '') {
            throw new ValidationException('Patient name is required.');
        }
    }

    /** @return array<string, mixed> */
    public function toPayload(#[\SensitiveParameter] string $subscriberId): array
    {
        $payload = ['subscriber_id' => $subscriberId, 'Name' => $this->name];
        $optional = [
            'Email' => $this->email,
            'MobilePhone' => $this->phone,
            'BirthDate' => $this->birthDate === null ? null : Date::ymd($this->birthDate),
            'OtherDocumentId' => $this->document,
            'DocumentId' => $this->documentId,
            'Notes' => $this->notes,
            'Sex' => $this->sex,
        ];
        foreach ($optional as $key => $value) {
            if ($value === null || trim($value) === '') {
                continue;
            }
            $payload[$key] = $value;
        }
        if ($this->ignoreSameDocument) $payload['IgnoreSameDoc'] = 'X';
        if ($this->ignoreSameName) $payload['IgnoreSameName'] = 'X';
        return $payload;
    }
}
