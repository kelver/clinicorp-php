<?php

declare(strict_types=1);

namespace Kelver\Clinicorp\Support;

use Kelver\Clinicorp\Exceptions\UnexpectedResponseException;
use Kelver\Clinicorp\Responses\ApiResponse;

/**
 * @internal Maps official response shapes to response objects. A payload that
 * does not look like the documented shape raises instead of becoming an empty
 * or all-null success.
 */
final class Hydrate
{
    /**
     * @template T of ApiResponse
     * @param class-string<T> $class
     * @return list<T>
     */
    public static function list(mixed $payload, string $class, bool $write = false): array
    {
        if (is_array($payload) && array_is_list($payload)) {
            return array_map(static fn (mixed $row): ApiResponse => self::object($row, $class, $write), $payload);
        }

        // Tolerate a single documented record where a list of them is documented.
        return [self::object($payload, $class, $write)];
    }

    /**
     * Remove the wrapper some reads put around their list, which the official
     * contract does not describe. `*` stands for keys that vary by account.
     * Anything else is returned unchanged, to be judged by the shape checks.
     */
    public static function unwrap(mixed $payload, string $key): mixed
    {
        if (! is_array($payload) || array_is_list($payload)) {
            return $payload;
        }

        $lists = $key === '*' ? $payload : array_intersect_key($payload, [$key => true]);
        if ($lists === [] || count($lists) !== count($payload)) {
            return $payload;
        }
        foreach ($lists as $list) {
            if (! is_array($list) || ! array_is_list($list)) {
                return $payload;
            }
        }

        return array_merge(...array_values($lists));
    }

    /**
     * @template T of ApiResponse
     * @param class-string<T> $class
     * @return array<string,T>
     */
    public static function map(mixed $payload, string $class, bool $write = false): array
    {
        if (! is_array($payload)) {
            throw self::unexpected($payload, $write);
        }

        $result = [];
        foreach ($payload as $key => $row) {
            $result[(string) $key] = self::object($row, $class, $write);
        }

        return $result;
    }

    /**
     * @template T of ApiResponse
     * @param class-string<T> $class
     * @return T
     */
    public static function object(mixed $payload, string $class, bool $write = false): ApiResponse
    {
        if (! is_array($payload) || array_intersect_key($payload, array_flip($class::fields())) === []) {
            throw self::unexpected($payload, $write);
        }

        return $class::fromArray($payload);
    }

    /**
     * @template T of ApiResponse
     * @param class-string<T> $class
     * @return T|null
     */
    public static function nullable(mixed $payload, string $class): ?ApiResponse
    {
        return $payload === null || $payload === [] ? null : self::object($payload, $class);
    }

    /** @return array<array-key,mixed> */
    public static function untyped(mixed $payload, bool $write = false): array
    {
        return is_array($payload) ? $payload : throw self::unexpected($payload, $write);
    }

    /**
     * @template T of ApiResponse
     * @param class-string<T> $class
     * @return T|null
     */
    public static function child(mixed $value, string $class): ?ApiResponse
    {
        return is_array($value) ? $class::fromArray($value) : null;
    }

    /**
     * @template T of ApiResponse
     * @param class-string<T> $class
     * @return list<T>|null
     */
    public static function children(mixed $value, string $class): ?array
    {
        return is_array($value)
            ? array_values(array_map(static fn (array $row): ApiResponse => $class::fromArray($row), array_filter($value, 'is_array')))
            : null;
    }

    public static function int(mixed $value): ?int
    {
        return is_int($value) ? $value : (is_numeric($value) ? (int) $value : null);
    }

    public static function float(mixed $value): ?float
    {
        return is_numeric($value) ? (float) $value : null;
    }

    public static function string(mixed $value): ?string
    {
        return is_scalar($value) ? (string) $value : null;
    }

    public static function bool(mixed $value): ?bool
    {
        if (is_bool($value) || $value === null) {
            return $value;
        }

        return match (is_scalar($value) ? strtolower((string) $value) : null) {
            '1', 'true', 'x' => true,
            '0', 'false', '' => false,
            default => null,
        };
    }

    /** @return array<array-key,mixed>|null */
    public static function array(mixed $value): ?array
    {
        return is_array($value) ? $value : null;
    }

    private static function unexpected(mixed $payload, bool $write): UnexpectedResponseException
    {
        return new UnexpectedResponseException($payload, $write);
    }
}
