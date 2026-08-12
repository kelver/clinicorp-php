<?php

declare(strict_types=1);

namespace Kelver\Clinicorp\Support;

/** @internal */
final class StructuralKey
{
    private const SAFE_SIMPLE_KEYS = [
        'error', 'message', 'description', 'detail',
        'code', 'status', 'data', 'result', 'results', 'item', 'items',
        'errors', 'success', 'type', 'count', 'total', 'page', 'pages',
        'meta', 'metadata', 'nested', 'safe',
    ];

    public static function isSafe(int|string $key): bool
    {
        if (! is_string($key)) {
            return false;
        }

        $normalized = strtolower($key);
        if (in_array($normalized, self::SAFE_SIMPLE_KEYS, true)) {
            return true;
        }

        if (preg_match('/^[A-Za-z_][A-Za-z0-9_]{0,63}$/', $key) !== 1) {
            return false;
        }

        if (str_contains($key, '_')) {
            return true;
        }

        return preg_match('/[a-z0-9][A-Z]/', $key) === 1;
    }
}
