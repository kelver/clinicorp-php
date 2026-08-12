<?php

declare(strict_types=1);

$root = dirname(__DIR__);
$inventory = json_decode(file_get_contents($root.'/resources/upstream-observed-operations.json'), true, 512, JSON_THROW_ON_ERROR);
$scope = json_decode(file_get_contents($root.'/resources/v1-scope.json'), true, 512, JSON_THROW_ON_ERROR);
$docs = file_get_contents($root.'/docs/v1-scope.md');

$v1 = array_values(array_unique($scope['v1_domains'] ?? []));
$deferred = array_values(array_unique($scope['deferred_domains'] ?? []));
$overlap = array_values(array_intersect($v1, $deferred));

if ($overlap !== []) {
    fwrite(STDERR, 'V1 scope overlap: '.implode(', ', $overlap)."\n");
    exit(1);
}

$observedDomains = [];
$v1Operations = 0;
$deferredOperations = 0;
foreach ($inventory['operations'] ?? [] as $operation) {
    $domain = (string) ($operation['domain'] ?? '');
    if ($domain === '') {
        fwrite(STDERR, "Observed operation without domain.\n");
        exit(1);
    }
    $observedDomains[$domain] = true;

    if (in_array($domain, $v1, true)) {
        $v1Operations++;
    } elseif (in_array($domain, $deferred, true)) {
        $deferredOperations++;
    } else {
        fwrite(STDERR, "Observed domain is not classified for v1: {$domain}\n");
        exit(1);
    }
}

$classified = array_fill_keys([...$v1, ...$deferred], true);
foreach (array_keys($classified) as $domain) {
    if (! isset($observedDomains[$domain])) {
        fwrite(STDERR, "V1 scope classifies unknown/unobserved domain: {$domain}\n");
        exit(1);
    }
    if (! str_contains($docs, '`'.$domain.'`')) {
        fwrite(STDERR, "V1 scope documentation does not mention domain: {$domain}\n");
        exit(1);
    }
}

if (count($v1) !== 13 || count($deferred) !== 4 || $v1Operations !== 40 || $deferredOperations !== 9) {
    fwrite(
        STDERR,
        sprintf(
            "Unexpected v1 classification. domains=%d/%d operations=%d/%d\n",
            count($v1),
            count($deferred),
            $v1Operations,
            $deferredOperations,
        )
    );
    exit(1);
}

fwrite(STDOUT, "V1 scope gate OK: 13 core domains / 40 operations; 4 deferred domains / 9 operations.\n");
