<?php

declare(strict_types=1);

require __DIR__.'/bootstrap.php';

use Kelver\Clinicorp\ClinicorpClient;
use Kelver\Clinicorp\Exceptions\ApiException;
use Kelver\Clinicorp\Http\Response;
use Kelver\Clinicorp\Support\Redactor;
use Kelver\Clinicorp\Support\SchemaInspector;
use Kelver\Clinicorp\Tests\Fakes\FakeTransport;

$assert = static function (bool $condition, string $message): void {
    if (! $condition) {
        throw new RuntimeException($message);
    }
};

$redacted = Redactor::payload([
    'Error' => 'Patient John Doe failed',
    'Message' => 'john@example.test',
    'john@example.test' => 'failure-email-key',
    '550e8400-e29b-41d4-a716-446655440000' => 'failure-uuid-key',
    'John' => 'failure-person-key',
    '12345678901' => 'failure-document-key',
    'context' => 'John Doe context value',
    'Code' => 'VALIDATION_FAILED',
    'normalField' => 'safe',
    'business_id' => 10,
]);
$json = json_encode($redacted, JSON_THROW_ON_ERROR);

$assert(($redacted['Error'] ?? null) === '[REDACTED]', 'Error free text must be redacted from retained payloads.');
$assert(($redacted['Message'] ?? null) === '[REDACTED]', 'Message free text must be redacted from retained payloads.');
$assert(! str_contains($json, 'john@example.test'), 'Dynamic email keys must not survive redaction.');
$assert(! str_contains($json, '550e8400-e29b-41d4-a716-446655440000'), 'Dynamic UUID keys must not survive redaction.');
$assert(! str_contains($json, '"John"'), 'Simple person-like dynamic keys must not survive redaction.');
$assert(! str_contains($json, '12345678901'), 'Numeric associative document-like keys must not survive redaction.');
foreach (['failure-email-key', 'failure-uuid-key', 'failure-person-key', 'failure-document-key', 'John Doe context value'] as $dynamicValue) {
    $assert(! str_contains($json, $dynamicValue), 'Scalar values behind dynamic keys must not survive redaction.');
}
$assert(($redacted['Code'] ?? null) === 'VALIDATION_FAILED', 'Known diagnostic machine-code fields should remain available.');
$assert(($redacted['normalField'] ?? null) === 'safe', 'CamelCase structural fields should remain available for diagnostics.');
$assert(array_key_exists('business_id', $redacted), 'Snake-case structural fields should remain available for diagnostics.');

$list = Redactor::payload([['Code' => 'A'], ['Code' => 'B']]);
$assert(array_is_list($list) && count($list) === 2, 'Actual list indexes must remain list indexes during redaction.');

$schema = SchemaInspector::describe([
    'John' => ['email' => 'value-never-inspected'],
    '12345678901' => 'value-never-inspected',
    '550e8400-e29b-41d4-a716-446655440000' => 'value-never-inspected',
    'normalField' => 'safe-value',
    'business_id' => 10,
]);
$schemaJson = json_encode($schema, JSON_THROW_ON_ERROR);
$assert(! str_contains($schemaJson, 'John'), 'Live schema inspection must mask simple person-like dynamic keys.');
$assert(! str_contains($schemaJson, '12345678901'), 'Live schema inspection must mask numeric document-like keys.');
$assert(! str_contains($schemaJson, '550e8400-e29b-41d4-a716-446655440000'), 'Live schema inspection must mask UUID-like keys.');
$assert(str_contains($schemaJson, 'normalField'), 'Live schema inspection should retain camelCase structural field names.');
$assert(str_contains($schemaJson, 'business_id'), 'Live schema inspection should retain snake-case structural field names.');
$assert(! str_contains($schemaJson, 'safe-value'), 'Live schema inspection must never retain scalar values.');

$ambiguousTransport = (new FakeTransport())->queue(new Response(
    400,
    '{"Error":"JohnDoe","Message":"Sensitive free text"}',
    ['x-request-id' => 'Patient John Doe'],
));
try {
    ClinicorpClient::make('u', 't', transport: $ambiguousTransport)->groups()->subscribers();
    throw new RuntimeException('Expected API exception for ambiguous upstream metadata.');
} catch (ApiException $exception) {
    $assert($exception->clinicorpError === null, 'Ambiguous mixed-case Error text must not be exposed as a machine code.');
    $assert($exception->requestId === null, 'Whitespace/free-text request IDs must not be exposed.');
    $assert(($exception->payload['Error'] ?? null) === '[REDACTED]', 'Retained Error payload must remain redacted.');
}

$machineTransport = (new FakeTransport())->queue(new Response(
    429,
    '{"Error":"RATE_LIMIT","Message":"Slow down"}',
    ['x-request-id' => 'req-123', 'retry-after' => '30'],
));
try {
    ClinicorpClient::make('u', 't', transport: $machineTransport)->groups()->subscribers();
    throw new RuntimeException('Expected API exception for machine-like upstream metadata.');
} catch (ApiException $exception) {
    $assert($exception->clinicorpError === 'RATE_LIMIT', 'Machine-like uppercase error codes should remain available.');
    $assert($exception->requestId === 'req-123', 'Machine-like request IDs should remain available.');
    $assert($exception->retryAfterSeconds === 30, 'Integer Retry-After metadata should remain available.');
}

fwrite(STDOUT, "Redactor and schema privacy tests passed.\n");
