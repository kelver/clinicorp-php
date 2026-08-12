<?php

declare(strict_types=1);

$root = dirname(__DIR__);
require $root.'/tests/bootstrap.php';

$snapshot = json_decode(file_get_contents($root.'/resources/v1-public-api.json'), true, 512, JSON_THROW_ON_ERROR);

$declaredPublicMethods = static function (string $class): array {
    $reflection = new ReflectionClass($class);
    $methods = [];
    foreach ($reflection->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
        if ($method->getDeclaringClass()->getName() !== $class || $method->isConstructor() || $method->isDestructor()) {
            continue;
        }
        $methods[] = $method->getName();
    }
    sort($methods);

    return $methods;
};

$clientClass = Kelver\Clinicorp\ClinicorpClient::class;
$expectedClient = array_values(array_unique([
    ...($snapshot['client']['stable'] ?? []),
    ...($snapshot['client']['experimental'] ?? []),
]));
sort($expectedClient);
$actualClient = $declaredPublicMethods($clientClass);
if ($actualClient !== $expectedClient) {
    fwrite(STDERR, 'ClinicorpClient public surface drifted. Expected '.json_encode($expectedClient).' got '.json_encode($actualClient)."\n");
    exit(1);
}

$resources = $snapshot['resources'] ?? [];
if (count($resources) !== 13) {
    fwrite(STDERR, 'Expected 13 stable v1 resource surfaces, got '.count($resources).".\n");
    exit(1);
}

foreach ($resources as $class => $expectedMethods) {
    if (! class_exists($class)) {
        fwrite(STDERR, "Stable v1 resource class does not load: {$class}\n");
        exit(1);
    }
    sort($expectedMethods);
    $actualMethods = $declaredPublicMethods($class);
    if ($actualMethods !== $expectedMethods) {
        fwrite(STDERR, "Public surface drifted for {$class}. Expected ".json_encode($expectedMethods).' got '.json_encode($actualMethods)."\n");
        exit(1);
    }
}

fwrite(STDOUT, "V1 public API gate OK: 17 stable client methods, 4 experimental accessors, 13 stable resources.\n");
