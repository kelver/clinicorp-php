<?php

declare(strict_types=1);

namespace Kelver\Clinicorp\DTO\CRM;

use Kelver\Clinicorp\Exceptions\ValidationException;

final readonly class CreateLeadData
{
    public function __construct(
        #[\SensitiveParameter] public string $name,
        #[\SensitiveParameter] public ?string $email = null,
        #[\SensitiveParameter] public ?string $phone = null,
        #[\SensitiveParameter] public ?string $boardName = null,
        #[\SensitiveParameter] public ?string $notes = null,
        #[\SensitiveParameter] public int|string|null $campaignId = null,
    ) {
        if (trim($this->name) === '') {
            throw new ValidationException('CRM lead name is required.');
        }
    }

    /** @return array<string,mixed> */
    public function toPayload(#[\SensitiveParameter] string $subscriberId): array
    {
        $payload = ['subscriber_id' => $subscriberId, 'Name' => $this->name];
        foreach ([
            'Email' => $this->email,
            'Phone' => $this->phone,
            'BoardName' => $this->boardName,
            'Notes' => $this->notes,
            'campaignId' => $this->campaignId,
        ] as $key => $value) {
            // Keep historical serialization semantics for this published DTO:
            // only null/exact-empty are omitted. New stricter behavior must be
            // exposed additively rather than changing existing callers.
            if ($value !== null && $value !== '') {
                $payload[$key] = $value;
            }
        }

        return $payload;
    }
}
