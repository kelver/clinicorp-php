<?php

declare(strict_types=1);

namespace Kelver\Clinicorp\Support;

final class Redactor
{
    private const SENSITIVE_KEY_FRAGMENTS = [
        'authorization', 'token', 'password', 'secret',
        'error', 'message', 'description', 'detail', 'stack', 'trace',
        'email', 'phone', 'mobile',
        'document', 'cpf', 'rg',
        'patient', 'person', 'professional', 'dentist',
        'name', 'birth',
        'address', 'street', 'postal', 'zipcode', 'zip_code',
        'notes', 'reason', 'procedure',
        'url', 'file',
        'subscriber',
    ];

    /**
     * @param array<array-key, mixed> $value
     * @return array<array-key, mixed>
     */
    public static function payload(array $value): array
    {
        $redacted = [];
        $dynamicIndex = 0;
        $isList = array_is_list($value);

        foreach ($value as $key => $item) {
            $dynamicKey = ! $isList && ! StructuralKey::isSafe($key);
            $outputKey = $key;
            if ($dynamicKey) {
                $dynamicIndex++;
                $outputKey = '[REDACTED_KEY_'.$dynamicIndex.']';
            }

            $normalized = strtolower((string) $key);
            if (self::isSensitive($normalized)) {
                $redacted[$outputKey] = '[REDACTED]';
                continue;
            }

            if (is_array($item)) {
                $redacted[$outputKey] = self::payload($item);
                continue;
            }

            if ($dynamicKey) {
                $redacted[$outputKey] = '[REDACTED]';
                continue;
            }

            $redacted[$outputKey] = self::isSensitiveScalar($item) ? '[REDACTED]' : $item;
        }

        return $redacted;
    }

    private static function isSensitive(string $key): bool
    {
        if ($key === 'id') {
            return true;
        }

        foreach (self::SENSITIVE_KEY_FRAGMENTS as $fragment) {
            if (str_contains($key, $fragment)) {
                return true;
            }
        }

        return false;
    }

    private static function isSensitiveScalar(mixed $value): bool
    {
        if (! is_string($value) || $value === '') {
            return false;
        }

        if (filter_var($value, FILTER_VALIDATE_EMAIL) !== false) {
            return true;
        }

        if (filter_var($value, FILTER_VALIDATE_URL) !== false) {
            return true;
        }

        $digits = preg_replace('/\D+/', '', $value);
        if (is_string($digits) && strlen($digits) >= 10 && strlen($digits) <= 14) {
            return true;
        }

        return false;
    }
}
