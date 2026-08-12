<?php

declare(strict_types=1);

namespace Kelver\Clinicorp\Resources;

use Kelver\Clinicorp\DTO\Migration\CreateConnectionMigrationData;
use Kelver\Clinicorp\DTO\Migration\CreateFileMigrationData;
use Kelver\Clinicorp\Exceptions\ValidationException;

final class MigrationsResource extends AbstractResource
{
    public function createFromConnection(#[\SensitiveParameter] CreateConnectionMigrationData $data): mixed
    {
        return $this->client->request('POST', '/migration/connection', json: $data->toPayload($this->subscriberId()));
    }

    public function createFromFile(#[\SensitiveParameter] CreateFileMigrationData $data): mixed
    {
        return $this->client->request('POST', '/migration/file', json: $data->toPayload($this->subscriberId()));
    }

    /**
     * Historical SDK name retained for compatibility. The upstream operation
     * requests an upload URL for the supplied migration file name.
     */
    public function uploadUrl(#[\SensitiveParameter] string $fileName): mixed
    {
        if (trim($fileName) === '') {
            throw new ValidationException('Migration file name is required.');
        }

        return $this->client->request('POST', '/migration/file/upload', json: [[
            'SubscriptionId' => $this->subscriberId(),
            'DataAccess' => ['FileName' => $fileName],
        ]]);
    }

    /**
     * Preferred semantic alias for uploadUrl(); both methods serialize the
     * exact same upstream request.
     */
    public function getUploadUrl(#[\SensitiveParameter] string $fileName): mixed
    {
        return $this->uploadUrl($fileName);
    }
}
