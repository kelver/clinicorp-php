<?php

declare(strict_types=1);

namespace Kelver\Clinicorp\Http;

use Kelver\Clinicorp\Exceptions\ValidationException;

final readonly class Request
{
    /**
     * @param array<string, string> $headers
     * @param array<string, scalar> $query
     * @param array<string, mixed>|list<mixed>|null $json
     */
    public function __construct(
        public string $method,
        #[\SensitiveParameter] public string $url,
        #[\SensitiveParameter] public array $headers = [],
        #[\SensitiveParameter] public array $query = [],
        #[\SensitiveParameter] public ?array $json = null,
        public float $timeout = 15.0,
    ) {
        if (preg_match("/^[!#$%&'*+.^_`|~0-9A-Za-z-]+$/", $this->method) !== 1) {
            throw new ValidationException('HTTP method must be a valid token.');
        }

        if (str_contains($this->url, "\r") || str_contains($this->url, "\n") || filter_var($this->url, FILTER_VALIDATE_URL) === false) {
            throw new ValidationException('HTTP request URL must be a valid absolute HTTP(S) URL.');
        }

        $parts = parse_url($this->url);
        $scheme = is_array($parts) ? strtolower((string) ($parts['scheme'] ?? '')) : '';
        if (
            ! is_array($parts)
            || ! in_array($scheme, ['http', 'https'], true)
            || ! isset($parts['host'])
            || isset($parts['user'])
            || isset($parts['pass'])
            || isset($parts['query'])
            || isset($parts['fragment'])
        ) {
            throw new ValidationException('HTTP request URL must be an absolute HTTP(S) URL without credentials, query or fragment.');
        }

        if (! is_finite($this->timeout) || $this->timeout <= 0) {
            throw new ValidationException('HTTP request timeout must be finite and greater than zero.');
        }

        foreach ($this->headers as $name => $value) {
            if (! is_string($name) || preg_match("/^[!#$%&'*+.^_`|~0-9A-Za-z-]+$/", $name) !== 1) {
                throw new ValidationException('HTTP header names must be valid tokens.');
            }
            if (! is_string($value) || str_contains($value, "\r") || str_contains($value, "\n")) {
                throw new ValidationException('HTTP header values must be strings without CR/LF characters.');
            }
        }

        foreach ($this->query as $name => $value) {
            if (! is_string($name) || $name === '') {
                throw new ValidationException('HTTP query parameter names must be non-empty strings.');
            }
            if (! is_scalar($value)) {
                throw new ValidationException('HTTP query parameter values must be scalar.');
            }
        }
    }

    public function uri(): string
    {
        if ($this->query === []) {
            return $this->url;
        }

        return $this->url.'?'.http_build_query($this->query, '', '&', PHP_QUERY_RFC3986);
    }

    /** @return array<string, mixed> */
    public function __debugInfo(): array
    {
        return [
            'method' => $this->method,
            'origin' => self::debugOrigin($this->url),
            'headerKeys' => array_values(array_map('strval', array_keys($this->headers))),
            'queryKeys' => array_values(array_map('strval', array_keys($this->query))),
            'hasJson' => $this->json !== null,
            'timeout' => $this->timeout,
        ];
    }

    private static function debugOrigin(string $url): string
    {
        $parts = parse_url($url);
        if (! is_array($parts) || ! isset($parts['scheme'], $parts['host'])) {
            return '[CONFIGURED]';
        }

        $origin = strtolower((string) $parts['scheme']).'://'.(string) $parts['host'];
        if (isset($parts['port'])) {
            $origin .= ':'.(int) $parts['port'];
        }

        return $origin;
    }
}
