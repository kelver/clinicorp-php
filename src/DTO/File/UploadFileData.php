<?php

declare(strict_types=1);

namespace Kelver\Clinicorp\DTO\File;

use Kelver\Clinicorp\Exceptions\ValidationException;
use Kelver\Clinicorp\Support\Identifier;

final readonly class UploadFileData
{
    public function __construct(
        #[\SensitiveParameter] public ?string $url = null,
        #[\SensitiveParameter] public ?string $localFile = null,
        #[\SensitiveParameter] public int|string|null $patientId = null,
        #[\SensitiveParameter] public ?string $patientName = null,
        #[\SensitiveParameter] public ?string $responseWebhookUrl = null,
    ) {
        if (($this->url === null || trim($this->url) === '') && ($this->localFile === null || trim($this->localFile) === '')) {
            throw new ValidationException('Clinicorp file upload requires url or localFile.');
        }
    }

    /** @return list<array<string,mixed>> */
    public function toPayload(): array
    {
        $item = [];

        if ($this->responseWebhookUrl !== null && trim($this->responseWebhookUrl) !== '') {
            $item['ResponseWebhookUrl'] = $this->responseWebhookUrl;
        }
        if ($this->url !== null && trim($this->url) !== '') {
            $item['Url'] = $this->url;
        }
        if ($this->localFile !== null && trim($this->localFile) !== '') {
            $item['LocalFile'] = $this->localFile;
        }
        if ($this->patientName !== null && trim($this->patientName) !== '') {
            $item['PatientName'] = $this->patientName;
        }

        $patientId = $this->patientId;
        if ($patientId !== null && Identifier::present($patientId)) {
            $item['PatinetId'] = Identifier::forApi($patientId);
        }

        return [$item];
    }
}
