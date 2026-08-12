<?php

declare(strict_types=1);

namespace Kelver\Clinicorp\Tools\Support;

final class OfficialOpenApiProbe
{
    /** @return list<string> */
    public static function discoverReferences(string $baseUrl, string $body): array
    {
        $references = [];
        preg_match_all('/["\']?(?:url|specUrl|configUrl)["\']?\s*:\s*["\']([^"\']+)["\']/i', $body, $matches);
        foreach ($matches[1] ?? [] as $reference) {
            if (! self::isPlausibleStaticReference($reference)) {
                continue;
            }

            $resolved = self::resolveUrl($baseUrl, $reference);
            if ($resolved !== null) {
                $references[] = $resolved;
            }
        }

        preg_match_all('/<script[^>]+src=["\']([^"\']+)["\']/i', $body, $scripts);
        foreach ($scripts[1] ?? [] as $reference) {
            if (! self::isPlausibleStaticReference($reference)) {
                continue;
            }

            $resolved = self::resolveUrl($baseUrl, $reference);
            if ($resolved !== null) {
                $references[] = $resolved;
            }
        }

        return array_values(array_unique($references));
    }

    /** @return array<string,mixed>|null */
    public static function extractEmbeddedDocument(string $body): ?array
    {
        if (preg_match('/\bvar\s+options\s*=\s*(\{.*?\})\s*;\s*var\s+url\s*=/s', $body, $matches) === 1) {
            $options = json_decode($matches[1], true);
            if (is_array($options) && isset($options['swaggerDoc']) && is_array($options['swaggerDoc'])) {
                return self::isOpenApiDocument($options['swaggerDoc']) ? $options['swaggerDoc'] : null;
            }
        }

        $trimmed = trim($body);
        if ($trimmed !== '' && str_starts_with($trimmed, '{')) {
            $decoded = json_decode($trimmed, true);
            if (is_array($decoded) && self::isOpenApiDocument($decoded)) {
                return $decoded;
            }
        }

        return null;
    }

    /** @param array<string,mixed> $document */
    public static function metadata(array $document, string $sourceUrl): array
    {
        if (! self::isOpenApiDocument($document)) {
            throw new \InvalidArgumentException('Document is not recognizable as OpenAPI/Swagger.');
        }

        $paths = is_array($document['paths'] ?? null) ? $document['paths'] : [];
        $operationCount = 0;
        foreach ($paths as $operations) {
            if (! is_array($operations)) {
                continue;
            }
            foreach (array_keys($operations) as $method) {
                if (in_array(strtolower((string) $method), ['get', 'post', 'put', 'patch', 'delete', 'head', 'options', 'trace'], true)) {
                    $operationCount++;
                }
            }
        }

        $canonical = json_encode($document, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);

        return [
            'source_url' => $sourceUrl,
            'format' => isset($document['openapi']) ? 'openapi' : 'swagger',
            'version' => (string) ($document['openapi'] ?? $document['swagger'] ?? ''),
            'title' => is_array($document['info'] ?? null) ? (string) ($document['info']['title'] ?? '') : '',
            'path_count' => count($paths),
            'operation_count' => $operationCount,
            'sha256' => hash('sha256', $canonical),
        ];
    }

    /** @param array<string,mixed> $document */
    public static function operationKeys(array $document): array
    {
        if (! self::isOpenApiDocument($document)) {
            return [];
        }

        $keys = [];
        foreach ($document['paths'] as $path => $operations) {
            if (! is_array($operations)) {
                continue;
            }
            foreach (array_keys($operations) as $method) {
                $method = strtolower((string) $method);
                if (in_array($method, ['get', 'post', 'put', 'patch', 'delete', 'head', 'options', 'trace'], true)) {
                    $keys[] = strtoupper($method).' '.$path;
                }
            }
        }
        sort($keys);
        return array_values(array_unique($keys));
    }

    /** @param array<string,mixed> $document */
    private static function isOpenApiDocument(array $document): bool
    {
        return (isset($document['openapi']) || isset($document['swagger']))
            && isset($document['paths'])
            && is_array($document['paths']);
    }

    private static function isPlausibleStaticReference(string $reference): bool
    {
        $reference = trim($reference);
        if ($reference === '' || strlen($reference) > 2048) {
            return false;
        }

        if (preg_match('/^(?:data|javascript):/i', $reference) === 1) {
            return false;
        }

        // Swagger bundles are frequently minified. Do not mistake JavaScript
        // expressions/templates for static URLs and recursively probe nonsense.
        foreach ([" ", "\t", "\r", "\n", '<', '>', '{', '}', '(', ')', ',', '`', '\\'] as $forbidden) {
            if (str_contains($reference, $forbidden)) {
                return false;
            }
        }

        return true;
    }

    private static function resolveUrl(string $baseUrl, string $reference): ?string
    {
        $reference = trim($reference);
        if (! self::isPlausibleStaticReference($reference)) {
            return null;
        }

        $base = parse_url($baseUrl);
        if (! is_array($base) || ! isset($base['scheme'], $base['host'])) {
            return null;
        }

        if (str_starts_with($reference, '//')) {
            return $base['scheme'].':'.$reference;
        }

        if (filter_var($reference, FILTER_VALIDATE_URL) !== false) {
            $parts = parse_url($reference);
            return is_array($parts) && in_array(strtolower((string) ($parts['scheme'] ?? '')), ['http', 'https'], true)
                ? $reference
                : null;
        }

        $relative = parse_url($reference);
        if ($relative === false) {
            return null;
        }

        $origin = $base['scheme'].'://'.$base['host'].(isset($base['port']) ? ':'.$base['port'] : '');
        $referencePath = (string) ($relative['path'] ?? '');
        if (str_starts_with($referencePath, '/')) {
            $resolvedPath = self::normalizePath($referencePath);
        } else {
            $basePath = (string) ($base['path'] ?? '/');
            $directory = str_ends_with($basePath, '/') ? $basePath : dirname($basePath).'/';
            $resolvedPath = self::normalizePath($directory.$referencePath);
        }

        $suffix = isset($relative['query']) ? '?'.$relative['query'] : '';
        $suffix .= isset($relative['fragment']) ? '#'.$relative['fragment'] : '';

        return $origin.$resolvedPath.$suffix;
    }

    private static function normalizePath(string $path): string
    {
        $segments = [];
        foreach (explode('/', $path) as $segment) {
            if ($segment === '' || $segment === '.') {
                continue;
            }
            if ($segment === '..') {
                array_pop($segments);
                continue;
            }
            $segments[] = $segment;
        }

        return '/'.implode('/', $segments);
    }
}
