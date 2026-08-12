<?php

declare(strict_types=1);

namespace Kelver\Clinicorp\Exceptions;

class ApiException extends ClinicorpException
{
    /** @param array<string, mixed>|list<mixed>|null $payload */
    public function __construct(
        string $message,
        public readonly int $status,
        public readonly int|string|null $clinicorpError = null,
        public readonly ?array $payload = null,
        public readonly ?string $requestId = null,
        public readonly ?int $retryAfterSeconds = null,
    ) {
        parent::__construct($message, $status);
    }
}
