<?php

declare(strict_types=1);

namespace Kelver\Clinicorp\Support;

/** @internal */
final class SchemaInspector
{
    /**
     * Return a values-free structural description suitable for live verification logs.
     * Dynamic-looking associative keys are masked because upstream data can use
     * identifiers or person-controlled values as keys.
     *
     * @return array<string, mixed>|string
     */
    public static function describe(mixed $value, int $maxDepth = 4, int $maxKeys = 40): array|string
    {
        return self::walk($value, 0, max(1, $maxDepth), max(1, $maxKeys));
    }

    /** @return array<string, mixed>|string */
    private static function walk(mixed $value, int $depth, int $maxDepth, int $maxKeys): array|string
    {
        if (! is_array($value)) {
            return get_debug_type($value);
        }

        if ($depth >= $maxDepth) {
            return array_is_list($value) ? 'list<depth-limit>' : 'array<depth-limit>';
        }

        if (array_is_list($value)) {
            return [
                'type' => 'list',
                'count' => count($value),
                'item' => $value === [] ? 'unknown' : self::walk($value[0], $depth + 1, $maxDepth, $maxKeys),
            ];
        }

        $shape = ['type' => 'object', 'keys' => []];
        $count = 0;
        $dynamicIndex = 0;
        foreach ($value as $key => $child) {
            if ($count >= $maxKeys) {
                $shape['truncated'] = true;
                break;
            }

            $safeKey = StructuralKey::isSafe($key) ? (string) $key : null;
            if ($safeKey === null) {
                $dynamicIndex++;
                $safeKey = '[dynamic-key-'.$dynamicIndex.']';
            }

            $shape['keys'][$safeKey] = self::walk($child, $depth + 1, $maxDepth, $maxKeys);
            $count++;
        }

        return $shape;
    }
}
