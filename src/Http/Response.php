<?php

declare(strict_types=1);

namespace Kelver\Clinicorp\Http;

use JsonException;
use Kelver\Clinicorp\Exceptions\TransportException;

final readonly class Response
{
    /** @param array<string, string> $headers */
    public function __construct(
        public int $status,
        #[\SensitiveParameter] public string $body,
        #[\SensitiveParameter] public array $headers = [],
    ) {
        if ($this->status < 100 || $this->status > 599) {
            throw new TransportException('HTTP transport returned an invalid status code.');
        }

        foreach ($this->headers as $name => $value) {
            if (! is_string($name) || preg_match("/^[!#$%&'*+.^_`|~0-9A-Za-z-]+$/", $name) !== 1) {
                throw new TransportException('HTTP transport returned an invalid header name.');
            }
            if (! is_string($value) || str_contains($value, "\r") || str_contains($value, "\n")) {
                throw new TransportException('HTTP transport returned an invalid header value.');
            }
        }
    }

    public function json(): mixed
    {
        if (trim($this->body) === '') {
            return null;
        }

        try {
            return json_decode($this->body, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new TransportException('Clinicorp returned a non-JSON response.', previous: $exception);
        }
    }

    public function header(string $name): ?string
    {
        $needle = strtolower($name);
        foreach ($this->headers as $key => $value) {
            if (strtolower($key) === $needle) {
                return $value;
            }
        }

        return null;
    }

    /** @return array<string, mixed> */
    public function __debugInfo(): array
    {
        return [
            'status' => $this->status,
            'bodyBytes' => strlen($this->body),
            'headerKeys' => array_values(array_map('strval', array_keys($this->headers))),
        ];
    }
}
