<?php

declare(strict_types=1);

/*
 * Proves the SDK against resources/official-contract.json: every operation is
 * reachable, every documented input can be sent under its wire name and type,
 * and every documented response field reaches a typed property.
 */

require __DIR__.'/bootstrap.php';

use Kelver\Clinicorp\ClinicorpClient;
use Kelver\Clinicorp\Http\Response;
use Kelver\Clinicorp\Tests\Support\FakeTransport;

$root = dirname(__DIR__);
$contract = json_decode((string) file_get_contents($root.'/resources/official-contract.json'), true, 512, JSON_THROW_ON_ERROR)['operations'];
$map = require $root.'/resources/sdk-map.php';

$failures = [];
$check = static function (bool $condition, string $message) use (&$failures): void {
    if (! $condition) {
        $failures[] = $message;
    }
};

/** A plausible argument for a declared parameter type. */
$argument = static function (ReflectionNamedType|ReflectionUnionType $type, string $name) use (&$argument): mixed {
    $names = array_map(static fn (ReflectionNamedType $t): string => $t->getName(), $type instanceof ReflectionUnionType ? $type->getTypes() : [$type]);
    if (in_array('DateTimeInterface', $names, true)) {
        return '2026-01-15';
    }
    if (in_array('int', $names, true)) {
        return 7;
    }
    if (enum_exists($names[0])) {
        return $names[0]::cases()[0];
    }
    if (class_exists($names[0])) {
        return new $names[0](...array_map(
            static fn (ReflectionParameter $p): mixed => $argument($p->getType(), $p->getName()),
            (new ReflectionClass($names[0]))->getConstructor()->getParameters(),
        ));
    }

    return match ($names[0]) {
        'bool' => true,
        'float' => 1.5,
        'string' => 'synthetic-'.$name,
        default => throw new RuntimeException("No synthetic value for {$names[0]} {$name}"),
    };
};

/** A payload with every documented field populated. */
$sample = static function (array $schema) use (&$sample, $map): mixed {
    // Fields the official description documents as numeric although the schema allows a string.
    foreach ($schema['properties'] ?? [] as $name => $property) {
        if (($map['responseTypes'][$name] ?? null) === 'number') {
            $schema['properties'][$name] = ['type' => 'number'];
        }
    }

    return match ($schema['type']) {
        'object' => ($schema['properties'] ?? []) === []
            ? ['anything' => 'x']
            : array_map($sample, $schema['properties']),
        'list' => [$sample($schema['items'])],
        'map' => ['key' => $sample($schema['items'])],
        'integer' => 7,
        'number' => 7.5,
        'boolean' => true,
        default => $schema['enum'][0] ?? 'text',
    };
};

/** Every documented value must be reachable through typed properties. */
$assertHydrated = static function (object $object, array $schema, string $context) use (&$assertHydrated, $check, $map): void {
    $values = get_object_vars($object);
    unset($values['raw']);
    // Keys seen on real accounts are outside the contract.
    foreach (array_keys($map['observed'][(new ReflectionClass($object))->getShortName()] ?? []) as $extra) {
        unset($values[$extra]);
    }
    $check(count($values) === count($schema['properties']), "{$context}: property count differs from documented fields");
    foreach ($values as $name => $value) {
        $check($value !== null, "{$context}: \${$name} was not hydrated");
    }
    foreach (array_values($schema['properties']) as $index => $property) {
        $value = array_values($values)[$index] ?? null;
        $nested = $property['type'] === 'list' ? $property['items'] : $property;
        $item = is_array($value) ? ($value[0] ?? null) : $value;
        if (is_object($item) && isset($nested['properties'])) {
            $assertHydrated($item, $nested, $context.'.'.$index);
        }
    }
};

$calls = [];
$sent = [];
foreach ($map['operations'] as $key => $entries) {
    foreach (is_array($entries[0]) ? $entries : [$entries] as [$resource, $method]) {
        $operation = $contract[$key];
        $transport = new FakeTransport();
        $client = ClinicorpClient::make('user', 'token', 'subscriber', transport: $transport);
        $reflection = new ReflectionMethod($client->{$resource}(), $method);

        $arguments = [];
        foreach ($reflection->getParameters() as $parameter) {
            if ($parameter->isVariadic()) {
                $arguments[] = $argument($parameter->getType(), $parameter->getName());
                continue;
            }
            if ($parameter->getType()->__toString() === 'array') {
                $class = 'Kelver\\Clinicorp\\Requests\\'.$map['lists'][$parameter->getName()];
                $value = [new $class(...array_map(
                    static fn (ReflectionParameter $p): mixed => $argument($p->getType(), $p->getName()),
                    (new ReflectionClass($class))->getConstructor()->getParameters(),
                ))];
            } else {
                $value = $argument($parameter->getType(), $parameter->getName());
            }
            $arguments[$parameter->getName()] = $value;
        }

        $response = $operation['response'];
        $options = (is_array($entries[0]) ? array_values(array_filter($entries, static fn (array $e): bool => $e[1] === $method))[0] : $entries)[3] ?? [];
        if ($options['list'] ?? false) {
            $response = ['type' => 'list', 'items' => $response];
        }
        $payload = $sample($response);
        $transport->queue(new Response(200, json_encode($payload, JSON_THROW_ON_ERROR | JSON_PRESERVE_ZERO_FRACTION)));

        $result = $reflection->invokeArgs($client->{$resource}(), $arguments);
        $request = $transport->lastRequest();
        $context = "{$resource}()->{$method}()";

        $check($key === $request->method.' '.substr($request->url, strlen('https://api.clinicorp.com/rest/v1')), "{$context}: wrong method or path");
        $sent[$key]['query'] = ($sent[$key]['query'] ?? []) + $request->query;
        $sent[$key]['body'] = $request->json;
        $calls[] = $context;

        $items = $response['type'] === 'object' ? [$result] : array_values($result);
        $schema = $response['type'] === 'object' ? $response : $response['items'];
        if (($schema['properties'] ?? []) !== []) {
            $check(is_object($items[0] ?? null), "{$context}: no response object");
            if (is_object($items[0] ?? null)) {
                $assertHydrated($items[0], $schema, $context);
            }
        }
    }
}

$checkValues = static function (array $values, array $schemas, array $required, string $context) use (&$checkValues, $check): void {
    foreach ($schemas as $wire => $schema) {
        $check(array_key_exists($wire, $values), "{$context}: documented input `{$wire}` cannot be sent");
        if (! array_key_exists($wire, $values)) {
            continue;
        }
        $value = $values[$wire];
        if (isset($schema['enum'])) {
            $check(in_array($value, $schema['enum'], true), "{$context}: `{$wire}` outside the documented enum");
        }
        match ($schema['type']) {
            'integer', 'number' => $check(is_int($value) || is_float($value), "{$context}: `{$wire}` must be sent as a number"),
            'string' => $check(is_string($value), "{$context}: `{$wire}` must be sent as a string"),
            'object' => $checkValues($value, $schema['properties'], [], "{$context}.{$wire}"),
            'list' => $checkValues($value[0], $schema['items']['properties'], [], "{$context}.{$wire}[]"),
            default => null,
        };
    }
    foreach (array_keys($values) as $wire) {
        $check(isset($schemas[$wire]), "{$context}: `{$wire}` is not in the official contract");
    }
};

foreach ($contract as $key => $operation) {
    $check(isset($sent[$key]), "{$key}: no SDK method");
    if (! isset($sent[$key])) {
        continue;
    }
    $ignored = array_flip($map['ignored'][$key] ?? []);

    // Query booleans travel as the strings "true"/"false".
    $params = array_map(static fn (array $s): array => $s['type'] === 'boolean' ? ['type' => 'string'] : $s, array_diff_key($operation['params'], $ignored));
    $checkValues($sent[$key]['query'], $params, [], $key);

    if ($operation['body'] !== null) {
        $body = $sent[$key]['body'];
        $schema = $operation['body'];
        if ($schema['type'] === 'list') {
            $body = $body[0];
            $schema = $schema['items'];
        }
        // Franchise goals send the target in a field named after `Name`.
        if (str_starts_with($key, 'POST /franchise/')) {
            $check(is_numeric($body[$body['Name']] ?? null), "{$key}: goal value is not sent");
            unset($body[$body['Name']]);
        }
        $checkValues($body, array_diff_key($schema['properties'], $ignored), $schema['required'] ?? [], $key);
    }
}

if ($failures !== []) {
    fwrite(STDERR, implode("\n", $failures)."\n".count($failures)." contract failures.\n");
    exit(1);
}
echo 'Contract tests passed: '.count($contract).' operations, '.count($calls)." SDK methods.\n";
