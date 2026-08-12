<?php

declare(strict_types=1);

require __DIR__.'/../tools/Support/OfficialOpenApiProbe.php';

use Kelver\Clinicorp\Tools\Support\OfficialOpenApiProbe;

$assert = static function (bool $condition, string $message): void {
    if (! $condition) {
        throw new RuntimeException($message);
    }
};

$html = <<<'HTML'
<!doctype html>
<script src="./swagger-ui-init.js"></script>
<script>window.ui = SwaggerUIBundle({ url: '/api-docs/openapi.json' });</script>
<script>const config = {"configUrl":"/api-docs/swagger-config"};</script>
HTML;
$references = OfficialOpenApiProbe::discoverReferences('https://api.clinicorp.com/api-docs/', $html);
$assert(
    in_array('https://api.clinicorp.com/api-docs/swagger-ui-init.js', $references, true),
    'OpenAPI probe should resolve relative Swagger initializer URLs.'
);
$assert(
    in_array('https://api.clinicorp.com/api-docs/openapi.json', $references, true),
    'OpenAPI probe should resolve root-relative spec URLs.'
);
$assert(
    in_array('https://api.clinicorp.com/api-docs/swagger-config', $references, true),
    'OpenAPI probe should recognize quoted JSON configUrl keys.'
);

$noisyHtml = $html.<<<'HTML'
<script>
const template = { url: '{url}/rest/v1' };
const expression = { specUrl: ',Re.createElement(' };
const tuple = { configUrl: ',s,o' };
const whitespace = { url: 'not a static path value' };
</script>
HTML;
$filteredReferences = OfficialOpenApiProbe::discoverReferences('https://api.clinicorp.com/api-docs/', $noisyHtml);
$assert(
    $filteredReferences === $references,
    'OpenAPI probe must reject dynamic/minified JavaScript expressions instead of recursively treating them as URLs.'
);

$document = [
    'openapi' => '3.0.3',
    'info' => ['title' => 'Clinicorp Synthetic Contract'],
    'paths' => [
        '/appointment/list' => ['get' => ['responses' => []]],
        '/patient/create' => ['post' => ['responses' => []]],
    ],
];
$initializer = 'var options = '.json_encode(['swaggerDoc' => $document], JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR).'; var url = options.swaggerUrl || null;';
$extracted = OfficialOpenApiProbe::extractEmbeddedDocument($initializer);
$assert($extracted === $document, 'Swagger UI Express embedded swaggerDoc should be extracted without JavaScript execution.');

$metadata = OfficialOpenApiProbe::metadata($extracted, 'https://api.clinicorp.com/api-docs/swagger-ui-init.js');
$assert($metadata['format'] === 'openapi' && $metadata['version'] === '3.0.3', 'OpenAPI metadata should preserve format/version.');
$assert($metadata['path_count'] === 2 && $metadata['operation_count'] === 2, 'OpenAPI metadata should count paths and HTTP operations.');
$assert(strlen((string) $metadata['sha256']) === 64, 'OpenAPI metadata should expose a SHA-256 contract fingerprint.');

$operations = OfficialOpenApiProbe::operationKeys($extracted);
$assert(
    $operations === ['GET /appointment/list', 'POST /patient/create'],
    'OpenAPI operation inventory should be canonical and sorted.'
);

$jsonDocument = json_encode($document, JSON_THROW_ON_ERROR);
$assert(OfficialOpenApiProbe::extractEmbeddedDocument($jsonDocument) === $document, 'Direct JSON OpenAPI should be recognized.');
$assert(OfficialOpenApiProbe::extractEmbeddedDocument('{"hello":"world"}') === null, 'Arbitrary JSON must not be mistaken for OpenAPI.');

fwrite(STDOUT, "Official OpenAPI probe parser tests passed.\n");
