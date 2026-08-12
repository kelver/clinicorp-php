<?php

declare(strict_types=1);

$root = dirname(__DIR__);
$manifest = json_decode(file_get_contents($root.'/resources/upstream-observed-operations.json'), true, 512, JSON_THROW_ON_ERROR);
$coverage = file_get_contents($root.'/docs/api-coverage.md');

if ($coverage === false) {
    fwrite(STDERR, "Unable to read docs/api-coverage.md\n");
    exit(1);
}

/** @var array<string, list<string>> $implemented */
$implemented = [];
$resourceIterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root.'/src/Resources'));
foreach ($resourceIterator as $file) {
    if (! $file->isFile() || $file->getExtension() !== 'php') {
        continue;
    }

    $contents = file_get_contents($file->getPathname());
    if ($contents === false) {
        fwrite(STDERR, 'Unable to read Resource: '.$file->getPathname()."\n");
        exit(1);
    }

    preg_match_all(
        "/->request\\(\\s*(['\"])(GET|POST|PUT|PATCH|DELETE|OPTIONS|HEAD)\\1\\s*,\\s*(['\"])(\\/[^'\"]+)\\3/s",
        $contents,
        $matches,
        PREG_SET_ORDER,
    );

    foreach ($matches as $match) {
        $key = $match[2].' '.$match[4];
        $implemented[$key] ??= [];
        $implemented[$key][] = substr($file->getPathname(), strlen($root) + 1);
    }
}

$operations = $manifest['operations'] ?? [];
if (count($operations) !== 49) {
    fwrite(STDERR, 'Expected 49 observed upstream operations, got '.count($operations).".\n");
    exit(1);
}

$errors = [];
$seen = [];
$manifestKeys = [];
foreach ($operations as $operation) {
    $domain = (string) ($operation['domain'] ?? '');
    $method = (string) ($operation['method'] ?? '');
    $endpoint = (string) ($operation['endpoint'] ?? '');
    $key = $method.' '.$endpoint;

    if ($domain === '' || $method === '' || $endpoint === '') {
        $errors[] = 'Observed operation has incomplete domain/method/endpoint metadata: '.json_encode($operation);
        continue;
    }
    if (isset($seen[$key])) {
        $errors[] = "Duplicate observed operation: {$key}";
        continue;
    }

    $seen[$key] = true;
    $manifestKeys[$key] = true;

    $rowPrefix = '| '.$domain.' | '.$method.' | `'.$endpoint.'` |';
    if (! str_contains($coverage, $rowPrefix)) {
        $errors[] = "Missing or method/domain-mismatched coverage row: {$key}";
    }

    if (! isset($implemented[$key])) {
        $wrongMethods = [];
        foreach (array_keys($implemented) as $implementedKey) {
            if (str_ends_with($implementedKey, ' '.$endpoint)) {
                $wrongMethods[] = $implementedKey;
            }
        }
        $suffix = $wrongMethods === [] ? '' : ' (found '.implode(', ', $wrongMethods).')';
        $errors[] = "Missing exact SDK method+endpoint request: {$key}{$suffix}";
    }
}

foreach ($implemented as $key => $files) {
    if (! isset($manifestKeys[$key])) {
        $errors[] = 'Resource contains an untracked upstream operation: '.$key.' in '.implode(', ', array_unique($files));
    }
}

if ($errors !== []) {
    foreach ($errors as $error) {
        fwrite(STDERR, $error."\n");
    }
    exit(1);
}

fwrite(
    STDOUT,
    'Coverage gate OK: '.count($operations).' observed operations match exact HTTP method + endpoint pairs in Resources and docs.'."\n",
);
