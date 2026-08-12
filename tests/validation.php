<?php

declare(strict_types=1);

require __DIR__.'/bootstrap.php';

use Kelver\Clinicorp\Auth\Credentials;
use Kelver\Clinicorp\ClientOptions;
use Kelver\Clinicorp\DTO\Appointment\AvailableTimesQuery;
use Kelver\Clinicorp\DTO\Appointment\CreateAppointmentData;
use Kelver\Clinicorp\DTO\Appointment\ListAppointmentsQuery;
use Kelver\Clinicorp\DTO\Patient\PatientSearchQuery;
use Kelver\Clinicorp\Exceptions\ConfigurationException;
use Kelver\Clinicorp\Exceptions\TransportException;
use Kelver\Clinicorp\Exceptions\ValidationException;
use Kelver\Clinicorp\Http\NativeTransport;
use Kelver\Clinicorp\Http\Request;
use Kelver\Clinicorp\Support\Date;

$assert = static function (bool $condition, string $message): void { if (! $condition) throw new RuntimeException($message); };
$expectValidation = static function (callable $callback, string $message) use ($assert): void { try { $callback(); } catch (ValidationException) { return; } $assert(false, $message); };
$expectValidation(static fn () => Date::ymd('2026-02-30'), 'Impossible calendar dates must fail instead of being normalized.');
$expectValidation(static fn () => Date::ymd('tomorrow'), 'Natural-language date strings must not depend on runtime clock/timezone parsing.');
$expectValidation(static fn () => Date::ymd('12/08/2026'), 'Ambiguous non-ISO date strings must be rejected.');
$assert(Date::ymd('2026-08-12T23:00:00-04:00') === '2026-08-12', 'RFC3339 date-time strings remain supported deterministically.');
$assert(Date::ymd('2026-08-12T23:00:00.123Z') === '2026-08-12', 'RFC3339 fractional date-time strings remain supported deterministically.');
$assert(Date::ymd(new DateTimeImmutable('2026-08-12T23:00:00+03:00')) === '2026-08-12', 'DateTimeInterface inputs remain supported.');
try {
    Date::ymd('2026-99-SECRET-BIRTHDATE');
    throw new RuntimeException('Expected invalid date format.');
} catch (ValidationException $exception) {
    $assert(! str_contains($exception->getMessage(), 'SECRET-BIRTHDATE'), 'Date validation errors must not echo raw personal input.');
}
$expectValidation(static fn () => new AvailableTimesQuery(1, 2, '2026-08-12', '2026-08-11'), 'Availability date ranges must reject inverted dates.');
$expectValidation(static fn () => new ListAppointmentsQuery('2026-08-12', '2026-08-11', 1), 'Appointment list date ranges must reject inverted dates.');
$expectValidation(static fn () => new CreateAppointmentData('Patient', '2026-08-12', '10:00', '10:30', '', 5), 'Appointment create must reject an empty clinic ID.');
$expectValidation(static fn () => new AvailableTimesQuery('   ', 2, '2026-08-12', '2026-08-12'), 'Required identifiers must reject whitespace-only values.');
$optionalWhitespace = new ListAppointmentsQuery('2026-08-12', '2026-08-12', 1, patientId: '   ', professionalId: '   ');
$optionalQuery = $optionalWhitespace->toQuery('subscriber');
$assert(! isset($optionalQuery['patientId']) && ! isset($optionalQuery['professionalId']), 'Optional whitespace identifiers must be omitted.');
$expectValidation(static fn () => new PatientSearchQuery(name: '   '), 'Patient search must reject whitespace-only criteria.');

$expectConfiguration = static function (callable $callback, string $message) use ($assert): void { try { $callback(); } catch (ConfigurationException) { return; } $assert(false, $message); };
$expectConfiguration(static fn () => new ClientOptions(baseUrl: 'https://user:secret@example.test/rest/v1'), 'Base URL must reject embedded credentials.');
$expectConfiguration(static fn () => new ClientOptions(baseUrl: 'https://example.test/rest/v1?token=secret'), 'Base URL must reject query strings.');
$expectConfiguration(static fn () => new ClientOptions(baseUrl: 'https://example.test/rest/../private'), 'Base URL must reject path traversal.');
$expectConfiguration(static fn () => new ClientOptions(baseUrl: 'https://example.test/rest/%2e%2e/private'), 'Base URL must reject encoded path traversal.');
$expectConfiguration(static fn () => new ClientOptions(baseUrl: 'https://example.test/rest%2fprivate'), 'Base URL must reject encoded path separators.');
$expectConfiguration(static fn () => new ClientOptions(baseUrl: 'https://exa mple.test/rest/v1'), 'Base URL must reject syntactically invalid hosts.');
$expectConfiguration(static fn () => new ClientOptions(baseUrl: "https://example.test/rest/v1\nX-Injected: yes"), 'Base URL must reject line breaks.');
$localhostOptions = new ClientOptions(baseUrl: '  http://localhost:8080/rest/v1  ', userAgent: '  sdk-test  ');
$assert($localhostOptions->baseUrl === 'http://localhost:8080/rest/v1', 'Base URL should be normalized before it is stored.');
$assert($localhostOptions->userAgent === 'sdk-test', 'User-Agent should be normalized before it is stored.');
$expectConfiguration(static fn () => new ClientOptions(timeout: INF), 'Timeout must reject non-finite values.');
$expectConfiguration(static fn () => new Credentials('user:invalid', 'token'), 'HTTP Basic username must reject colon separators.');
$expectConfiguration(static fn () => new Credentials('user', 'token', '   '), 'Configured subscriber ID must reject whitespace-only values; use null until selected.');
$expectConfiguration(static fn () => new ClientOptions(userAgent: "sdk\r\nX-Injected: yes"), 'User-Agent must reject header injection.');

$nativeTransport = new NativeTransport();
$statusMethod = new ReflectionMethod(NativeTransport::class, 'statusFromHeaders'); $statusMethod->setAccessible(true);
$normalizeMethod = new ReflectionMethod(NativeTransport::class, 'normalizeHeaders'); $normalizeMethod->setAccessible(true);
$headerBlocks = ['HTTP/1.1 100 Continue','X-Request-Id: interim-id','HTTP/1.1 429 Too Many Requests','X-Request-Id: final-id','Retry-After: 30'];
$assert($statusMethod->invoke($nativeTransport, $headerBlocks) === 429, 'Native transport must use the final HTTP status block.');
$normalizedHeaders = $normalizeMethod->invoke($nativeTransport, $headerBlocks);
$assert(($normalizedHeaders['x-request-id'] ?? null) === 'final-id', 'Native transport must discard metadata from interim header blocks.');
$assert(($normalizedHeaders['retry-after'] ?? null) === '30', 'Native transport must retain final response metadata.');

try {
    $nativeTransport->send(new Request(method: 'GET', url: 'http://127.0.0.1:9/unreachable', query: ['PatientId' => 'SECRET-PATIENT', 'subscriber_id' => 'SECRET-SUBSCRIBER'], timeout: 0.05));
    throw new RuntimeException('Expected local transport failure.');
} catch (TransportException $exception) {
    $assert(! str_contains($exception->getMessage(), 'SECRET-PATIENT'), 'Transport failures must not expose patient query values.');
    $assert(! str_contains($exception->getMessage(), 'SECRET-SUBSCRIBER'), 'Transport failures must not expose subscriber query values.');
    $assert(! str_contains($exception->getMessage(), '127.0.0.1'), 'Transport failures should not expose raw request URIs.');
}

$debugCredentials = new Credentials('debug-user', 'SECRET-TOKEN', 'SECRET-SUBSCRIBER');
$debugRequest = new Request(method: 'POST', url: 'https://example.test/SECRET-PATH', headers: ['Authorization' => 'Basic SECRET-AUTH', 'Accept' => 'application/json'], query: ['PatientId' => 'SECRET-PATIENT', 'token' => 'SECRET-URL'], json: ['PatientName' => 'SECRET-NAME']);
$debugResponse = new \Kelver\Clinicorp\Http\Response(200, '{"PatientName":"SECRET-RESPONSE"}', ['Location' => 'https://example.test/signed?token=SECRET-LOCATION']);
ob_start(); var_dump($debugCredentials, $debugRequest, $debugResponse); $debugOutput = (string) ob_get_clean();
foreach (['SECRET-TOKEN','SECRET-SUBSCRIBER','SECRET-AUTH','SECRET-PATIENT','SECRET-NAME','SECRET-RESPONSE','SECRET-LOCATION','SECRET-PATH','SECRET-URL'] as $secret) $assert(! str_contains($debugOutput, $secret), "Debug output must not expose {$secret}.");
$tokenParameter = new ReflectionParameter([Credentials::class, '__construct'], 'token');
$assert($tokenParameter->getAttributes(SensitiveParameter::class) !== [], 'Credential token should be marked SensitiveParameter.');
$baseUrlParameter = new ReflectionParameter([ClientOptions::class, '__construct'], 'baseUrl');
$assert($baseUrlParameter->getAttributes(SensitiveParameter::class) !== [], 'Configured base URL should be marked SensitiveParameter.');
$patientNameParameter = new ReflectionParameter([CreateAppointmentData::class, '__construct'], 'patientName');
$assert($patientNameParameter->getAttributes(SensitiveParameter::class) !== [], 'Appointment patient name should be marked SensitiveParameter.');
$patientDocumentParameter = new ReflectionParameter([PatientSearchQuery::class, '__construct'], 'document');
$assert($patientDocumentParameter->getAttributes(SensitiveParameter::class) !== [], 'Patient search document should be marked SensitiveParameter.');
$uploadUrlParameter = new ReflectionParameter([\Kelver\Clinicorp\DTO\File\UploadFileData::class, '__construct'], 'url');
$assert($uploadUrlParameter->getAttributes(SensitiveParameter::class) !== [], 'File upload URL should be marked SensitiveParameter.');

fwrite(STDOUT, "Validation and transport privacy tests passed.\n");
