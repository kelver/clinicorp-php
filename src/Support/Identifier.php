<?php

declare(strict_types=1);

namespace Kelver\Clinicorp\Support;

use Kelver\Clinicorp\Exceptions\ValidationException;

/** @internal */
final class Identifier
{
    public static function present(int|string|null $value): bool
    {
        return $value !== null && trim((string) $value) !== '';
    }

    public static function required(int|string $value, string $field): void
    {
        if (! self::present($value)) {
            throw new ValidationException("{$field} is required.");
        }
    }

    /**
     * Clinicorp's real API can distinguish JSON/query numeric IDs from strings.
     * Keep the public PHP API ergonomic (`int|string`) while emitting a native
     * integer for canonical decimal ID strings when PHP can represent it safely.
     *
     * Non-numeric identifiers, values with leading zeroes and integers larger
     * than PHP_INT_MAX are preserved as strings to avoid lossy coercion.
     */
    public static function forApi(int|string $value): int|string
    {
        if (is_int($value)) {
            return $value;
        }

        if (preg_match('/^(?:0|[1-9][0-9]*)$/D', $value) !== 1) {
            return $value;
        }

        $max = (string) PHP_INT_MAX;
        if (strlen($value) > strlen($max)) {
            return $value;
        }
        if (strlen($value) === strlen($max) && strcmp($value, $max) > 0) {
            return $value;
        }

        return (int) $value;
    }
}
