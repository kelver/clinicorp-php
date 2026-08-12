<?php

declare(strict_types=1);

$root = dirname(__DIR__);
require $root.'/tests/bootstrap.php';

$manifest = json_decode(
    file_get_contents($root.'/resources/sensitive-parameters.json'),
    true,
    512,
    JSON_THROW_ON_ERROR,
);

$errors = [];
$checked = 0;
foreach ($manifest['requirements'] ?? [] as $requirement) {
    $class = $requirement['class'] ?? null;
    $method = $requirement['method'] ?? null;
    $parameters = $requirement['parameters'] ?? null;

    if (! is_string($class) || ! is_string($method) || ! is_array($parameters)) {
        $errors[] = 'Malformed sensitive-parameters manifest entry.';
        continue;
    }

    if (! class_exists($class)) {
        $errors[] = "Sensitive-parameters class does not load: {$class}";
        continue;
    }

    try {
        $reflection = new ReflectionMethod($class, $method);
    } catch (ReflectionException) {
        $errors[] = "Sensitive-parameters method does not exist: {$class}::{$method}";
        continue;
    }

    $actual = [];
    foreach ($reflection->getParameters() as $parameter) {
        $actual[$parameter->getName()] = $parameter;
    }

    foreach ($parameters as $parameterName) {
        if (! is_string($parameterName) || $parameterName === '') {
            $errors[] = "Invalid parameter name in {$class}::{$method}.";
            continue;
        }
        if (! isset($actual[$parameterName])) {
            $errors[] = "Sensitive parameter no longer exists: {$class}::{$method}(\${$parameterName}).";
            continue;
        }
        $checked++;
        if ($actual[$parameterName]->getAttributes(SensitiveParameter::class) === []) {
            $errors[] = "Missing #[SensitiveParameter]: {$class}::{$method}(\${$parameterName}).";
        }
    }
}

if ($errors !== []) {
    foreach ($errors as $error) {
        fwrite(STDERR, $error."\n");
    }
    exit(1);
}

fwrite(STDOUT, "Sensitive-parameter gate OK: {$checked} required parameters are redacted from stack traces.\n");
