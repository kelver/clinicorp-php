<?php

declare(strict_types=1);

namespace Kelver\Clinicorp;

use Kelver\Clinicorp\Exceptions\ConfigurationException;

final readonly class ClientOptions
{
    public string $baseUrl;
    public float $timeout;
    public string $userAgent;

    public function __construct(
        #[\SensitiveParameter] string $baseUrl = 'https://api.clinicorp.com/rest/v1',
        float $timeout = 15.0,
        string $userAgent = 'kelver/clinicorp-php',
    ) {
        $baseUrl = trim($baseUrl);
        $parts = parse_url($baseUrl);
        if (
            $baseUrl === ''
            || str_contains($baseUrl, "\r")
            || str_contains($baseUrl, "\n")
            || filter_var($baseUrl, FILTER_VALIDATE_URL) === false
            || $parts === false
            || ! in_array(strtolower((string) ($parts['scheme'] ?? '')), ['http', 'https'], true)
            || trim((string) ($parts['host'] ?? '')) === ''
            || isset($parts['user'])
            || isset($parts['pass'])
            || isset($parts['query'])
            || isset($parts['fragment'])
            || self::hasUnsafePath((string) ($parts['path'] ?? ''))
        ) {
            throw new ConfigurationException(
                'Clinicorp base URL must be an absolute HTTP(S) origin/path without credentials, query, fragment, traversal or encoded path separators.'
            );
        }

        if (! is_finite($timeout) || $timeout <= 0) {
            throw new ConfigurationException('Clinicorp timeout must be a finite number greater than zero.');
        }

        $userAgent = trim($userAgent);
        if ($userAgent === '' || str_contains($userAgent, "\r") || str_contains($userAgent, "\n")) {
            throw new ConfigurationException('Clinicorp user agent must be non-empty and cannot contain line breaks.');
        }

        $this->baseUrl = $baseUrl;
        $this->timeout = $timeout;
        $this->userAgent = $userAgent;
    }

    private static function hasUnsafePath(string $path): bool
    {
        foreach (explode('/', trim($path, '/')) as $segment) {
            $decoded = rawurldecode($segment);
            if (
                $decoded === '.'
                || $decoded === '..'
                || str_contains($decoded, '/')
                || str_contains($decoded, '\\')
                || str_contains($decoded, "\r")
                || str_contains($decoded, "\n")
            ) {
                return true;
            }
        }

        return false;
    }
}
