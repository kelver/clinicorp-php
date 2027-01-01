<?php

declare(strict_types=1);

namespace Kelver\Clinicorp\Responses;

/**
 * Every response object keeps the untouched upstream record in `raw`.
 *
 * @property-read array<array-key,mixed> $raw
 */
interface ApiResponse
{
    /** @return list<string> Wire names documented by the official API. */
    public static function fields(): array;

    /** @param array<array-key,mixed> $data */
    public static function fromArray(array $data): static;
}
