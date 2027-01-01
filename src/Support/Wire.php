<?php

declare(strict_types=1);

namespace Kelver\Clinicorp\Support;

use DateTimeInterface;
use Kelver\Clinicorp\Exceptions\ValidationException;

/** @internal Serialization of SDK arguments into official wire values. */
final class Wire
{
    /**
     * Drop the arguments that were not provided. Empty strings are kept because
     * the official API uses them to clear optional fields.
     *
     * @template T
     * @param array<string,T|null> $values
     * @return array<string,T>
     */
    public static function compact(array $values): array
    {
        return array_filter($values, static fn (mixed $value): bool => $value !== null);
    }

    /** An `integer`/`number` identifier in the official contract. */
    public static function id(int|string|null $value, string $field): int|string|null
    {
        if ($value === null) {
            return null;
        }
        Identifier::required($value, $field);

        return Identifier::forApi($value);
    }

    /** An identifier that the official contract declares as `string`. */
    public static function stringId(int|string|null $value, string $field): ?string
    {
        if ($value === null) {
            return null;
        }
        Identifier::required($value, $field);

        return (string) $value;
    }

    /**
     * One identifier, or several as the comma-separated list the API accepts.
     *
     * @param int|string|list<int|string> $value
     */
    public static function idList(int|string|array $value, string $field): int|string
    {
        if (! is_array($value)) {
            Identifier::required($value, $field);

            return Identifier::forApi($value);
        }

        self::notEmpty($value, $field);
        foreach ($value as $item) {
            Identifier::required($item, $field);
        }

        return count($value) === 1 ? Identifier::forApi(reset($value)) : implode(',', $value);
    }

    /** A date the contract declares as a `YYYYMMDD` integer. */
    public static function atomicDate(DateTimeInterface|string|null $value): ?int
    {
        return $value === null ? null : (int) Date::compact($value);
    }

    /** @return ($value is null ? null : string) */
    public static function date(DateTimeInterface|string|null $value, string $format): ?string
    {
        if ($value === null || $value === '') {
            return $value;
        }

        return $format === 'Ymd' ? Date::compact($value) : Date::ymd($value);
    }

    public static function requiredDate(DateTimeInterface|string $value, string $format): string
    {
        return $format === 'Ymd' ? Date::compact($value) : Date::ymd($value);
    }

    public static function boolean(?bool $value): ?string
    {
        return $value === null ? null : ($value ? 'true' : 'false');
    }

    public static function required(string $value, string $field): string
    {
        if (trim($value) === '') {
            throw new ValidationException("{$field} is required.");
        }

        return $value;
    }

    /** @param array<array-key,mixed> $items */
    public static function notEmpty(array $items, string $field): void
    {
        if ($items === []) {
            throw new ValidationException("At least one of {$field} is required.");
        }
    }

    /** @param list<mixed> $values */
    public static function anyOf(array $values, string $field): void
    {
        foreach ($values as $value) {
            if ($value !== null && trim((string) $value) !== '') {
                return;
            }
        }

        throw new ValidationException("At least one non-empty {$field} is required.");
    }
}
