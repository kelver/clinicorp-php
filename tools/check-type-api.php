<?php

declare(strict_types=1);

$root = dirname(__DIR__);
require $root.'/tests/bootstrap.php';

$write = in_array('--write', $argv, true);
$path = $root.'/resources/v1-type-api.json';
$publicApi = json_decode(file_get_contents($root.'/resources/v1-public-api.json'), true, 512, JSON_THROW_ON_ERROR);

/** @return list<string> */
$stableClasses = static function () use ($root, $publicApi): array {
    $classes = [
        Kelver\Clinicorp\Auth\Credentials::class,
        Kelver\Clinicorp\ClientOptions::class,
        Kelver\Clinicorp\Contracts\Transport::class,
        Kelver\Clinicorp\Exceptions\ApiException::class,
        Kelver\Clinicorp\Exceptions\AuthenticationException::class,
        Kelver\Clinicorp\Exceptions\ClinicorpException::class,
        Kelver\Clinicorp\Exceptions\ConfigurationException::class,
        Kelver\Clinicorp\Exceptions\RateLimitException::class,
        Kelver\Clinicorp\Exceptions\TransportException::class,
        Kelver\Clinicorp\Exceptions\ValidationException::class,
        Kelver\Clinicorp\Http\NativeTransport::class,
        Kelver\Clinicorp\Http\Request::class,
        Kelver\Clinicorp\Http\Response::class,
        Kelver\Clinicorp\ClinicorpClient::class,
    ];

    foreach (array_keys($publicApi['resources'] ?? []) as $class) {
        $classes[] = $class;
    }

    $dtoDirs = ['Appointment', 'Business', 'Common', 'File', 'Patient', 'Procedure', 'Product', 'Professional', 'User'];
    foreach ($dtoDirs as $dir) {
        foreach (glob($root.'/src/DTO/'.$dir.'/*.php') ?: [] as $file) {
            $relative = substr($file, strlen($root.'/src/'));
            $classes[] = 'Kelver\\Clinicorp\\'.str_replace(['/', '.php'], ['\\', ''], $relative);
        }
    }

    $classes = array_values(array_unique($classes));
    sort($classes);
    return $classes;
};

$normalizeType = static function (?ReflectionType $type) use (&$normalizeType): string {
    if ($type === null) {
        return 'mixed';
    }
    if ($type instanceof ReflectionNamedType) {
        $name = $type->getName();
        if ($type->allowsNull() && $name !== 'mixed' && $name !== 'null') {
            $parts = [$name, 'null'];
            sort($parts);
            return implode('|', $parts);
        }
        return $name;
    }
    if ($type instanceof ReflectionUnionType) {
        $parts = array_map($normalizeType, $type->getTypes());
        $parts = array_values(array_unique($parts));
        sort($parts);
        return implode('|', $parts);
    }
    if ($type instanceof ReflectionIntersectionType) {
        $parts = array_map($normalizeType, $type->getTypes());
        sort($parts);
        return implode('&', $parts);
    }
    return (string) $type;
};

$default = static function (ReflectionParameter $parameter): string {
    if (! $parameter->isDefaultValueAvailable()) {
        return '';
    }
    if ($parameter->isDefaultValueConstant()) {
        return '='.(string) $parameter->getDefaultValueConstantName();
    }
    return '='.json_encode($parameter->getDefaultValue(), JSON_THROW_ON_ERROR | JSON_PRESERVE_ZERO_FRACTION | JSON_UNESCAPED_SLASHES);
};

/** @return list<string> */
$build = static function () use ($stableClasses, $normalizeType, $default, $publicApi): array {
    $lines = [];
    foreach ($stableClasses() as $class) {
        if (! class_exists($class) && ! interface_exists($class)) {
            throw new RuntimeException("Stable public type does not load: {$class}");
        }
        $r = new ReflectionClass($class);
        $kind = $r->isInterface() ? 'interface' : ($r->isEnum() ? 'enum' : 'class');
        $flags = [];
        if ($r->isFinal()) $flags[] = 'final';
        if (method_exists($r, 'isReadOnly') && $r->isReadOnly()) $flags[] = 'readonly';
        $lines[] = "type {$class} {$kind}".($flags ? ' '.implode(',', $flags) : '');

        $interfaces = $r->getInterfaceNames();
        sort($interfaces);
        if ($interfaces !== []) {
            $lines[] = "interfaces {$class} ".implode(',', $interfaces);
        }

        foreach ($r->getReflectionConstants(ReflectionClassConstant::IS_PUBLIC) as $constant) {
            if ($constant->getDeclaringClass()->getName() !== $class) continue;
            $lines[] = "const {$class}::{$constant->getName()}=".json_encode($constant->getValue(), JSON_THROW_ON_ERROR | JSON_PRESERVE_ZERO_FRACTION | JSON_UNESCAPED_SLASHES);
        }

        $properties = array_filter(
            $r->getProperties(ReflectionProperty::IS_PUBLIC),
            static fn (ReflectionProperty $p): bool => $p->getDeclaringClass()->getName() === $class
        );
        usort($properties, static fn ($a, $b) => strcmp($a->getName(), $b->getName()));
        foreach ($properties as $p) {
            $ro = method_exists($p, 'isReadOnly') && $p->isReadOnly() ? ':readonly' : '';
            $lines[] = "property {$class}::\${$p->getName()}:".$normalizeType($p->getType()).$ro;
        }

        $allowedMethods = null;
        if ($class === Kelver\Clinicorp\ClinicorpClient::class) {
            $allowedMethods = $publicApi['client']['stable'] ?? [];
        } elseif (isset(($publicApi['resources'] ?? [])[$class])) {
            $allowedMethods = $publicApi['resources'][$class];
        }

        $methods = array_filter(
            $r->getMethods(ReflectionMethod::IS_PUBLIC),
            static function (ReflectionMethod $m) use ($class, $allowedMethods): bool {
                if ($m->getDeclaringClass()->getName() !== $class) return false;
                if ($m->isConstructor() || $m->isDestructor()) return true;
                return $allowedMethods === null || in_array($m->getName(), $allowedMethods, true);
            }
        );
        usort($methods, static fn ($a, $b) => strcmp($a->getName(), $b->getName()));
        foreach ($methods as $m) {
            $parts = [];
            foreach ($m->getParameters() as $p) {
                $segment = $normalizeType($p->getType()).' ';
                if ($p->isPassedByReference()) $segment .= '&';
                if ($p->isVariadic()) $segment .= '...';
                $segment .= '$'.$p->getName().$default($p);
                $parts[] = $segment;
            }
            $static = $m->isStatic() ? ' static' : '';
            $lines[] = "method{$static} {$class}::{$m->getName()}(".implode(',', $parts).'):'.$normalizeType($m->getReturnType());
        }
    }
    sort($lines);
    return array_values(array_unique($lines));
};

$signatures = $build();
$canonical = implode("\n", $signatures)."\n";
$current = [
    'schema_version' => 3,
    'stable_type_count' => count($stableClasses()),
    'signature_count' => count($signatures),
    'sha256' => hash('sha256', $canonical),
];
if ($write) {
    file_put_contents($path, json_encode($current, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR)."\n");
    fwrite(STDOUT, 'Wrote v1 type API fingerprint: '.count($signatures)." signatures.\n");
    exit(0);
}

$expected = json_decode(file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
if ($expected !== $current) {
    fwrite(STDERR, 'Expected fingerprint: '.json_encode($expected, JSON_UNESCAPED_SLASHES)."\n");
    fwrite(STDERR, 'Current fingerprint:  '.json_encode($current, JSON_UNESCAPED_SLASHES)."\n");
    fwrite(STDERR, "Stable v1 type surface drifted. Review SemVer impact; refresh only for an intentional compatible/pre-1.0 change.\n");
    exit(1);
}

fwrite(STDOUT, 'V1 type API gate OK: '.count($stableClasses()).' stable public types / '.count($signatures)." signatures match fingerprint.\n");
