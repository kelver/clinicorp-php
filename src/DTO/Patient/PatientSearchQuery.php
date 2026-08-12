<?php

declare(strict_types=1);

namespace Kelver\Clinicorp\DTO\Patient;

use Kelver\Clinicorp\Exceptions\ValidationException;
use Kelver\Clinicorp\Support\Identifier;

final readonly class PatientSearchQuery
{
    public function __construct(
        #[\SensitiveParameter] public int|string|null $patientId = null,
        #[\SensitiveParameter] public ?string $document = null,
        #[\SensitiveParameter] public ?string $email = null,
        #[\SensitiveParameter] public ?string $name = null,
        #[\SensitiveParameter] public ?string $phone = null,
    ) {
        $criteria = [$this->patientId, $this->document, $this->email, $this->name, $this->phone];
        $hasCriterion = false;
        foreach ($criteria as $criterion) {
            if ($criterion !== null && trim((string) $criterion) !== '') {
                $hasCriterion = true;
                break;
            }
        }
        if (! $hasCriterion) {
            throw new ValidationException('At least one non-empty patient search criterion is required.');
        }
    }

    /** @return array<string, scalar> */
    public function toQuery(#[\SensitiveParameter] string $subscriberId): array
    {
        $query = ['subscriber_id' => $subscriberId];

        if ($this->patientId !== null && Identifier::present($this->patientId)) {
            $query['PatientId'] = Identifier::forApi($this->patientId);
        }

        $optionalStrings = [
            'OtherDocumentId' => $this->document,
            'Email' => $this->email,
            'Name' => $this->name,
            'Phone' => $this->phone,
        ];
        foreach ($optionalStrings as $key => $value) {
            if ($value !== null && trim($value) !== '') {
                $query[$key] = $value;
            }
        }

        return $query;
    }
}
