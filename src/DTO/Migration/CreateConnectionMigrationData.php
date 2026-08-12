<?php

declare(strict_types=1);

namespace Kelver\Clinicorp\DTO\Migration;

use Kelver\Clinicorp\Exceptions\ValidationException;

final readonly class CreateConnectionMigrationData
{
    public function __construct(
        public string $databaseType,
        public string $migrationType,
        #[\SensitiveParameter] public string $host,
        #[\SensitiveParameter] public string $database,
        #[\SensitiveParameter] public string $user,
        #[\SensitiveParameter] public string $password = '',
    ) {
        foreach (['databaseType' => $this->databaseType, 'migrationType' => $this->migrationType, 'host' => $this->host, 'database' => $this->database, 'user' => $this->user] as $field => $value) {
            if (trim($value) === '') {
                throw new ValidationException("Migration {$field} is required.");
            }
        }
    }

    /** @return list<array<string,mixed>> */
    public function toPayload(#[\SensitiveParameter] string $subscriberId): array
    {
        return [[
            'SubscriptionId' => $subscriberId,
            'DataAccess' => [
                'DatabaseType' => $this->databaseType,
                'MigrationType' => $this->migrationType,
                'Host' => $this->host,
                'Password' => $this->password,
                'Database' => $this->database,
                'User' => $this->user,
            ],
        ]];
    }
}
