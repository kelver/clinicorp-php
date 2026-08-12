<?php

declare(strict_types=1);

namespace Kelver\Clinicorp\DTO\Migration;

use Kelver\Clinicorp\Exceptions\ValidationException;

final readonly class CreateFileMigrationData
{
    public function __construct(
        #[\SensitiveParameter] public string $fileName,
        public ?string $databaseType = null,
        public ?string $migrationType = null,
    ) {
        if (trim($this->fileName) === '') {
            throw new ValidationException('Migration file name is required.');
        }
    }

    /** @return list<array<string,mixed>> */
    public function toPayload(#[\SensitiveParameter] string $subscriberId): array
    {
        $dataAccess = ['FileName' => $this->fileName];
        // Keep the historical published DTO behavior: exact empty strings are
        // omitted, while non-empty strings (including whitespace) are preserved.
        if ($this->databaseType !== null && $this->databaseType !== '') {
            $dataAccess['DatabaseType'] = $this->databaseType;
        }
        if ($this->migrationType !== null && $this->migrationType !== '') {
            $dataAccess['MigrationType'] = $this->migrationType;
        }

        return [['SubscriptionId' => $subscriberId, 'DataAccess' => $dataAccess]];
    }
}
