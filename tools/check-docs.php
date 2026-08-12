<?php

declare(strict_types=1);

$root = dirname(__DIR__);

$required = [
    'README.md',
    'CHANGELOG.md',
    'SECURITY.md',
    'docs/index.md',
    'docs/architecture.md',
    'docs/authentication.md',
    'docs/error-handling.md',
    'docs/versioning.md',
    'docs/api-coverage.md',
    'docs/api-reference.md',
    'docs/upstream-observations.md',
    'docs/integration-guide.md',
    'docs/laravel.md',
    'docs/appointment-flow.md',
    'docs/v1-scope.md',
    'docs/agent/integration-playbook.md',
    'docs/agent/route-catalog.md',
    'resources/upstream-observed-operations.json',
];

$resourceDocs = [
    'analytics', 'appointments', 'businesses', 'crm', 'estimates', 'files', 'financial', 'groups',
    'migrations', 'operational', 'patients', 'payments', 'procedures', 'products', 'professionals', 'sales', 'users',
];
foreach ($resourceDocs as $resource) {
    $required[] = 'docs/resources/'.$resource.'.md';
}

$errors = [];
foreach ($required as $relative) {
    if (! file_exists($root.'/'.$relative)) {
        $errors[] = "Missing public documentation artifact: {$relative}";
    }
}

$markdownFiles = [$root.'/README.md', $root.'/CHANGELOG.md', $root.'/SECURITY.md'];
$iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root.'/docs'));
foreach ($iterator as $file) {
    if ($file->isFile() && strtolower($file->getExtension()) === 'md') {
        $markdownFiles[] = $file->getPathname();
    }
}
$markdownFiles = array_values(array_unique($markdownFiles));

foreach ($markdownFiles as $file) {
    if (! is_file($file)) {
        continue;
    }
    $contents = file_get_contents($file);
    if ($contents === false) {
        $errors[] = 'Unable to read '.substr($file, strlen($root) + 1);
        continue;
    }

    preg_match_all('/!?\[[^\]]*\]\(([^)]+)\)/', $contents, $matches);
    foreach ($matches[1] ?? [] as $target) {
        $target = trim((string) $target);
        if ($target === '' || str_starts_with($target, '#') || preg_match('/^[a-z][a-z0-9+.-]*:/i', $target) === 1) {
            continue;
        }

        $target = preg_replace('/\s+["\'][^"\']*["\']$/', '', $target) ?? $target;
        $target = explode('#', $target, 2)[0];
        $target = explode('?', $target, 2)[0];
        if ($target === '') {
            continue;
        }

        $resolved = dirname($file).'/'.rawurldecode($target);
        if (! file_exists($resolved)) {
            $errors[] = substr($file, strlen($root) + 1)." links to missing relative target: {$target}";
        }
    }
}

$inventoryPath = $root.'/resources/upstream-observed-operations.json';
$humanPath = $root.'/docs/api-reference.md';
$agentPath = $root.'/docs/agent/route-catalog.md';
if (is_file($inventoryPath) && is_file($humanPath) && is_file($agentPath)) {
    $inventory = json_decode(file_get_contents($inventoryPath), true, 512, JSON_THROW_ON_ERROR);
    $operations = $inventory['operations'] ?? [];
    if (count($operations) !== 49) {
        $errors[] = 'Expected exactly 49 observed upstream operations in public inventory; got '.count($operations).'.';
    }

    $human = file_get_contents($humanPath) ?: '';
    $agent = file_get_contents($agentPath) ?: '';
    foreach ($operations as $operation) {
        $method = strtoupper((string) ($operation['method'] ?? ''));
        $endpoint = (string) ($operation['endpoint'] ?? '');
        if ($method === '' || $endpoint === '') {
            $errors[] = 'Malformed operation in public inventory.';
            continue;
        }

        $humanPattern = '/'.preg_quote($method, '/').'\s+`'.preg_quote($endpoint, '/').'`/';
        $agentNeedle = '`'.$method.' '.$endpoint.'`';
        if (preg_match($humanPattern, $human) !== 1) {
            $errors[] = "Human API reference is missing {$method} {$endpoint}.";
        }
        if (! str_contains($agent, $agentNeedle)) {
            $errors[] = "Agent route catalog is missing {$method} {$endpoint}.";
        }
    }
}

$contracts = [
    'README.md' => ['kelver/clinicorp-php', 'ClinicorpClient', 'Laravel 12+'],
    'docs/integration-guide.md' => ['ClinicorpClient', 'composer require', 'appointments'],
    'docs/api-reference.md' => ['49 observed Clinicorp operations', 'GET `/appointment/list`'],
    'docs/agent/integration-playbook.md' => ['route-catalog.md'],
];
foreach ($contracts as $relative => $needles) {
    $contents = @file_get_contents($root.'/'.$relative);
    if (! is_string($contents)) {
        continue;
    }
    foreach ($needles as $needle) {
        if (! str_contains($contents, $needle)) {
            $errors[] = "{$relative} is missing required public integration contract text: {$needle}";
        }
    }
}

if ($errors !== []) {
    foreach ($errors as $error) {
        fwrite(STDERR, $error."\n");
    }
    exit(1);
}

fwrite(STDOUT, 'Public documentation gate OK: '.count($required).' required artifacts, links and 49-route human/agent coverage are synchronized.'."\n");
