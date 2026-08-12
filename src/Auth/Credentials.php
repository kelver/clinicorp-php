<?php

declare(strict_types=1);

namespace Kelver\Clinicorp\Auth;

use Kelver\Clinicorp\Exceptions\ConfigurationException;

final readonly class Credentials
{
    public function __construct(
        #[\SensitiveParameter] public string $username,
        #[\SensitiveParameter] public string $token,
        #[\SensitiveParameter] public ?string $subscriberId = null,
    ) {
        if (trim($this->username) === '') {
            throw new ConfigurationException('Clinicorp API username cannot be empty.');
        }

        if (str_contains($this->username, ':')) {
            throw new ConfigurationException('Clinicorp API username cannot contain a colon when using HTTP Basic authentication.');
        }

        if (trim($this->token) === '') {
            throw new ConfigurationException('Clinicorp API token cannot be empty.');
        }

        if ($this->subscriberId !== null && trim($this->subscriberId) === '') {
            throw new ConfigurationException('Clinicorp subscriber ID cannot be blank when configured. Use null until a subscriber is selected.');
        }
    }

    /** @return array<string, mixed> */
    public function __debugInfo(): array
    {
        return [
            'username' => '[CONFIGURED]',
            'token' => '[REDACTED]',
            'subscriberId' => $this->subscriberId === null ? null : '[CONFIGURED]',
        ];
    }

    public function basicAuthorization(): string
    {
        return 'Basic '.base64_encode($this->username.':'.$this->token);
    }

    public function requireSubscriberId(): string
    {
        $subscriberId = trim((string) $this->subscriberId);

        if ($subscriberId === '') {
            throw new ConfigurationException(
                'Clinicorp subscriber ID is required for this operation. Configure it once on the client credentials.'
            );
        }

        return $subscriberId;
    }

    public function withSubscriberId(#[\SensitiveParameter] string $subscriberId): self
    {
        if (trim($subscriberId) === '') {
            throw new ConfigurationException('Clinicorp subscriber ID cannot be empty.');
        }

        return new self($this->username, $this->token, $subscriberId);
    }
}
