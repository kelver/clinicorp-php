<?php

declare(strict_types=1);

namespace Kelver\Clinicorp\Tools\Support;

use RuntimeException;

/**
 * Reads the official Clinicorp OpenAPI document and reduces it to the structural
 * contract the SDK is generated from (no descriptions, no examples).
 */
final class OfficialSpec
{
    public const URL = 'https://api.clinicorp.com/api-docs/swagger-ui-init.js';

    /** @return array<string,mixed> */
    public static function extract(string $script): array
    {
        $marker = strpos($script, '"swaggerDoc"');
        $start = $marker === false ? false : strpos($script, '{', $marker);
        if ($start === false) {
            throw new RuntimeException('No embedded swaggerDoc found in the Clinicorp documentation script.');
        }

        $depth = 0;
        $inString = false;
        for ($i = $start, $length = strlen($script); $i < $length; $i++) {
            $char = $script[$i];
            if ($inString) {
                if ($char === '\\') {
                    $i++;
                } elseif ($char === '"') {
                    $inString = false;
                }
                continue;
            }
            if ($char === '"') {
                $inString = true;
            } elseif ($char === '{') {
                $depth++;
            } elseif ($char === '}' && --$depth === 0) {
                $document = json_decode(substr($script, $start, $i - $start + 1), true, 512, JSON_THROW_ON_ERROR);
                if (! is_array($document) || ! isset($document['paths'])) {
                    break;
                }

                return $document;
            }
        }

        throw new RuntimeException('The embedded swaggerDoc is not a readable OpenAPI document.');
    }

    /**
     * @param array<string,mixed> $document
     * @return array<string,array<string,mixed>>
     */
    public static function operations(array $document): array
    {
        $operations = [];
        foreach ($document['paths'] as $path => $methods) {
            foreach ($methods as $method => $operation) {
                if (! in_array($method, ['get', 'post', 'put', 'patch', 'delete'], true)) {
                    continue;
                }

                $params = [];
                foreach ($operation['parameters'] ?? [] as $parameter) {
                    $parameter = self::resolve($document, $parameter);
                    $params[$parameter['name']] = self::schema($document, $parameter['schema'] ?? [])
                        + ['required' => (bool) ($parameter['required'] ?? false)];
                }

                $body = $operation['requestBody']['content']['application/json']['schema'] ?? null;
                $response = null;
                foreach ($operation['responses'] ?? [] as $status => $definition) {
                    $definition = self::resolve($document, $definition);
                    if (str_starts_with((string) $status, '2')) {
                        $schema = $definition['content']['application/json']['schema'] ?? null;
                        $response = $schema === null ? null : self::schema($document, $schema);
                        break;
                    }
                }

                $operations[strtoupper($method).' '.$path] = [
                    'params' => $params,
                    'body' => $body === null ? null : self::schema($document, $body),
                    'response' => $response,
                ];
            }
        }
        ksort($operations);

        return $operations;
    }

    /**
     * @param array<string,mixed> $document
     * @param array<string,mixed> $node
     * @return array<string,mixed>
     */
    private static function resolve(array $document, array $node): array
    {
        while (isset($node['$ref'])) {
            $target = $document;
            foreach (explode('/', substr((string) $node['$ref'], 2)) as $part) {
                $target = $target[$part] ?? throw new RuntimeException('Broken reference in the OpenAPI document.');
            }
            $node = $target;
        }

        return $node;
    }

    /**
     * `allOf` is merged, `oneOf` uses its first branch when that branch is
     * structured and becomes `any` when the branches are scalars.
     *
     * @param array<string,mixed> $document
     * @param array<string,mixed> $schema
     * @return array<string,mixed>
     */
    private static function schema(array $document, array $schema): array
    {
        $schema = self::resolve($document, $schema);

        if (isset($schema['allOf'])) {
            $merged = ['type' => 'object', 'properties' => [], 'required' => []];
            foreach ($schema['allOf'] as $branch) {
                $branch = self::schema($document, $branch);
                $merged['properties'] += $branch['properties'] ?? [];
                $merged['required'] = array_values(array_unique([...$merged['required'], ...($branch['required'] ?? [])]));
            }

            return $merged;
        }

        if (isset($schema['oneOf']) || isset($schema['anyOf'])) {
            $first = self::schema($document, ($schema['oneOf'] ?? $schema['anyOf'])[0]);

            return in_array($first['type'], ['object', 'list', 'map'], true) ? $first : ['type' => 'any'];
        }

        if (($schema['type'] ?? null) === 'array' || isset($schema['items'])) {
            return ['type' => 'list', 'items' => self::schema($document, $schema['items'] ?? [])];
        }

        if (isset($schema['properties'])) {
            $properties = [];
            foreach ($schema['properties'] as $name => $property) {
                $properties[$name] = self::schema($document, $property);
            }

            return ['type' => 'object', 'properties' => $properties, 'required' => array_values($schema['required'] ?? [])];
        }

        if (is_array($schema['additionalProperties'] ?? null)) {
            return ['type' => 'map', 'items' => self::schema($document, $schema['additionalProperties'])];
        }

        $result = ['type' => $schema['type'] ?? 'any'];
        if (isset($schema['enum'])) {
            $result['enum'] = array_values($schema['enum']);
        }

        return $result;
    }
}
