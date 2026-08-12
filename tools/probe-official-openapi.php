<?php

declare(strict_types=1);

use Kelver\Clinicorp\Tools\Support\OfficialOpenApiProbe;

$root = dirname(__DIR__);
require $root.'/tools/Support/OfficialOpenApiProbe.php';

$docsUrl = 'https://api.clinicorp.com/api-docs/';
$jsonOutput = in_array('--json', $argv, true);
$writeMetadata = in_array('--write-metadata', $argv, true);

$parts = parse_url($docsUrl);
if (
    ! is_array($parts)
    || strtolower((string) ($parts['scheme'] ?? '')) !== 'https'
    || strtolower((string) ($parts['host'] ?? '')) !== 'api.clinicorp.com'
) {
    fwrite(STDERR, "Official Clinicorp docs URL is invalid.\n");
    exit(2);
}

$officialHost = 'api.clinicorp.com';
$origin = 'https://api.clinicorp.com';
$docsPath = (string) ($parts['path'] ?? '/');
$docsDirectory = str_ends_with($docsPath, '/') ? $docsPath : dirname($docsPath).'/';

/** @return string|null */
$fetch = static function (string $url): ?string {
    $context = stream_context_create([
        'http' => [
            'method' => 'GET',
            'header' => "Accept: application/json, application/javascript, text/javascript, text/html, */*\r\nUser-Agent: kelver/clinicorp-php-openapi-probe",
            'ignore_errors' => true,
            'timeout' => 10.0,
            'follow_location' => 2,
            'max_redirects' => 2,
        ],
        'ssl' => [
            'verify_peer' => true,
            'verify_peer_name' => true,
        ],
    ]);

    $body = @file_get_contents($url, false, $context);
    return is_string($body) && $body !== '' ? $body : null;
};

$candidates = [
    $docsUrl,
    $origin.$docsDirectory.'swagger-ui-init.js',
    $origin.$docsDirectory.'swagger-initializer.js',
    $origin.$docsDirectory.'swagger-config',
    $origin.$docsDirectory.'openapi.json',
    $origin.$docsDirectory.'swagger.json',
    $origin.'/openapi.json',
    $origin.'/swagger.json',
    $origin.'/api-docs/openapi.json',
    $origin.'/api-docs/swagger.json',
    $origin.'/api-docs/swagger-ui-init.js',
];

$seen = [];
$document = null;
$sourceUrl = null;
$attempted = [];
while ($candidates !== [] && count($seen) < 30) {
    $url = array_shift($candidates);
    if (! is_string($url) || isset($seen[$url])) {
        continue;
    }

    $candidateParts = parse_url($url);
    if (
        ! is_array($candidateParts)
        || strtolower((string) ($candidateParts['scheme'] ?? '')) !== 'https'
        || strtolower((string) ($candidateParts['host'] ?? '')) !== $officialHost
    ) {
        continue;
    }

    $seen[$url] = true;
    $attempted[] = $url;
    $body = $fetch($url);
    if ($body === null) {
        continue;
    }

    $embedded = OfficialOpenApiProbe::extractEmbeddedDocument($body);
    if ($embedded !== null) {
        $document = $embedded;
        $sourceUrl = $url;
        break;
    }

    foreach (OfficialOpenApiProbe::discoverReferences($url, $body) as $reference) {
        $referenceParts = parse_url($reference);
        if (
            is_array($referenceParts)
            && strtolower((string) ($referenceParts['scheme'] ?? '')) === 'https'
            && strtolower((string) ($referenceParts['host'] ?? '')) === $officialHost
            && ! isset($seen[$reference])
        ) {
            $candidates[] = $reference;
        }
    }
}

if ($document === null || $sourceUrl === null) {
    $result = [
        'found' => false,
        'docs_url' => $docsUrl,
        'attempted' => $attempted,
        'message' => 'No machine-readable JSON/embedded swaggerDoc was discovered from the official Clinicorp docs host.',
    ];

    if ($jsonOutput) {
        fwrite(STDOUT, json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR)."\n");
    } else {
        fwrite(STDOUT, "Official OpenAPI probe did not locate a JSON/embedded spec.\n");
        foreach ($attempted as $url) {
            fwrite(STDOUT, "- attempted {$url}\n");
        }
    }
    exit(2);
}

$metadata = OfficialOpenApiProbe::metadata($document, $sourceUrl);
$officialOperations = OfficialOpenApiProbe::operationKeys($document);
$inventory = json_decode(file_get_contents($root.'/resources/upstream-observed-operations.json'), true, 512, JSON_THROW_ON_ERROR);
$observedOperations = [];
foreach ($inventory['operations'] ?? [] as $operation) {
    $observedOperations[] = strtoupper((string) ($operation['method'] ?? '')).' '.(string) ($operation['endpoint'] ?? '');
}
sort($observedOperations);
$observedOperations = array_values(array_unique($observedOperations));

$result = [
    'found' => true,
    'observed_at' => gmdate('Y-m-d\TH:i:s\Z'),
    ...$metadata,
    'inventory_diff' => [
        'official_not_observed' => array_values(array_diff($officialOperations, $observedOperations)),
        'observed_not_official' => array_values(array_diff($observedOperations, $officialOperations)),
        'official_operation_count' => count($officialOperations),
        'observed_operation_count' => count($observedOperations),
    ],
];

if ($writeMetadata) {
    file_put_contents(
        $root.'/resources/official-openapi-metadata.json',
        json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR)."\n",
    );
}

if ($jsonOutput) {
    fwrite(STDOUT, json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR)."\n");
} else {
    fwrite(STDOUT, "Official OpenAPI located: {$sourceUrl}\n");
    fwrite(STDOUT, '- format/version: '.$metadata['format'].' '.$metadata['version']."\n");
    fwrite(STDOUT, '- paths/operations: '.$metadata['path_count'].'/'.$metadata['operation_count']."\n");
    fwrite(STDOUT, '- sha256: '.$metadata['sha256']."\n");
    fwrite(STDOUT, '- official not observed: '.count($result['inventory_diff']['official_not_observed'])."\n");
    fwrite(STDOUT, '- observed not official: '.count($result['inventory_diff']['observed_not_official'])."\n");
    if ($writeMetadata) {
        fwrite(STDOUT, "Wrote resources/official-openapi-metadata.json\n");
    }
}
