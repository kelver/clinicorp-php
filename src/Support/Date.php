<?php

declare(strict_types=1);

namespace Kelver\Clinicorp\Support;

use DateTimeImmutable;
use DateTimeInterface;
use Kelver\Clinicorp\Exceptions\ValidationException;

final class Date
{
    public static function ymd(DateTimeInterface|string $date): string
    {
        return self::parse($date)->format('Y-m-d');
    }

    public static function compact(DateTimeInterface|string $date): string
    {
        return self::parse($date)->format('Ymd');
    }

    private static function parse(DateTimeInterface|string $date): DateTimeImmutable
    {
        if ($date instanceof DateTimeInterface) {
            return DateTimeImmutable::createFromInterface($date);
        }

        $date = trim($date);
        if ($date === '') {
            throw new ValidationException('Date cannot be empty.');
        }

        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) === 1) {
            return self::createStrict('!Y-m-d', $date, substr($date, 0, 10));
        }

        if (preg_match(
            '/^(\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2})(?:\.(\d{1,6}))?(Z|[+-]\d{2}:\d{2})$/',
            $date,
            $matches,
        ) === 1) {
            $fraction = $matches[2];
            $normalized = $matches[1]
                .($fraction === '' ? '' : '.'.str_pad($fraction, 6, '0'))
                .$matches[3];
            $format = $fraction === '' ? '!Y-m-d\TH:i:sP' : '!Y-m-d\TH:i:s.uP';

            return self::createStrict($format, $normalized, substr($date, 0, 10));
        }

        throw new ValidationException('Date strings must use YYYY-MM-DD or RFC3339 format.');
    }

    private static function createStrict(string $format, string $value, string $expectedDate): DateTimeImmutable
    {
        $parsed = DateTimeImmutable::createFromFormat($format, $value);
        $errors = DateTimeImmutable::getLastErrors();
        if (
            $parsed === false
            || (is_array($errors) && (($errors['warning_count'] ?? 0) > 0 || ($errors['error_count'] ?? 0) > 0))
            || $parsed->format('Y-m-d') !== $expectedDate
        ) {
            throw new ValidationException('Invalid calendar date.');
        }

        return $parsed;
    }
}
