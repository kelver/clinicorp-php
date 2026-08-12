<?php

declare(strict_types=1);

namespace Kelver\Clinicorp\Support;

final class Payload
{
    /** @var list<string> */
    private const RECORD_KEYS = [
        'data', 'Data',
        'items', 'Items',
        'results', 'Results',
        'appointments', 'Appointments',
        'records', 'Records',
        'rows', 'Rows',
        'list', 'List',
    ];

    /**
     * Normalize the list envelopes observed across Clinicorp integrations.
     * Exact list payloads remain the fast path; only known wrapper keys recurse.
     *
     * @param mixed $payload
     * @return list<array<string, mixed>>
     */
    public static function records(mixed $payload): array
    {
        if (! is_array($payload)) {
            return [];
        }

        if (array_is_list($payload)) {
            return array_values(array_filter($payload, 'is_array'));
        }

        foreach (self::RECORD_KEYS as $key) {
            if (! array_key_exists($key, $payload) || ! is_array($payload[$key])) {
                continue;
            }

            $candidate = $payload[$key];
            if (array_is_list($candidate)) {
                return array_values(array_filter($candidate, 'is_array'));
            }

            $nested = self::records($candidate);
            if ($nested !== []) {
                return $nested;
            }
        }

        return [$payload];
    }

    /**
     * Normalize one record using the same known envelopes as records().
     *
     * @return array<string, mixed>
     */
    public static function record(mixed $payload): array
    {
        $records = self::records($payload);

        return $records[0] ?? [];
    }

    /** @param array<string, mixed> $data */
    public static function first(array $data, string ...$keys): mixed
    {
        foreach ($keys as $key) {
            if (array_key_exists($key, $data)) {
                return $data[$key];
            }
        }

        if ($data === [] || $keys === []) {
            return null;
        }

        $caseInsensitive = [];
        foreach ($data as $key => $value) {
            $caseInsensitive[strtolower($key)] ??= $value;
        }

        foreach ($keys as $key) {
            $normalized = strtolower($key);
            if (array_key_exists($normalized, $caseInsensitive)) {
                return $caseInsensitive[$normalized];
            }
        }

        return null;
    }

    public static function nullableInt(mixed $value): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }

        return is_numeric($value) ? (int) $value : null;
    }

    public static function nullableFloat(mixed $value): ?float
    {
        if ($value === null || $value === '') {
            return null;
        }

        return is_numeric($value) ? (float) $value : null;
    }

    public static function nullableBool(mixed $value): ?bool
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (is_bool($value)) {
            return $value;
        }

        if (is_int($value) || is_float($value)) {
            return (bool) $value;
        }

        if (is_string($value)) {
            $normalized = strtolower(trim($value));
            if (in_array($normalized, ['1', 'true', 'yes', 'y', 'x', 'ok', 'success'], true)) {
                return true;
            }
            if (in_array($normalized, ['0', 'false', 'no', 'n'], true)) {
                return false;
            }
        }

        return null;
    }

    public static function nullableString(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        if (is_scalar($value)) {
            return (string) $value;
        }

        return null;
    }

    public static function nullableIdentifier(mixed $value): int|string|null
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (is_int($value) || is_string($value)) {
            return $value;
        }

        if (is_float($value) && floor($value) === $value) {
            return (int) $value;
        }

        return null;
    }
}
