<?php

declare(strict_types=1);

require __DIR__.'/bootstrap.php';

use Kelver\Clinicorp\ClinicorpClient;
use Kelver\Clinicorp\DTO\Appointment\Appointment;
use Kelver\Clinicorp\DTO\Appointment\AppointmentCollection;
use Kelver\Clinicorp\DTO\Appointment\CreateOnlineSchedulingData;
use Kelver\Clinicorp\DTO\Appointment\ScheduleOccupation;
use Kelver\Clinicorp\DTO\Appointment\ScheduleOccupationCollection;
use Kelver\Clinicorp\DTO\Professional\Professional;
use Kelver\Clinicorp\DTO\User\User;
use Kelver\Clinicorp\Exceptions\AuthenticationException;
use Kelver\Clinicorp\Exceptions\RateLimitException;
use Kelver\Clinicorp\Exceptions\TransportException;
use Kelver\Clinicorp\Http\Response;
use Kelver\Clinicorp\Support\Payload;
use Kelver\Clinicorp\Support\SchemaInspector;
use Kelver\Clinicorp\Tests\Fakes\FakeTransport;

$assert = static function (bool $condition, string $message): void {
    if (! $condition) throw new RuntimeException($message);
};

$records = Payload::records(['Data' => ['Results' => [['Id' => 1, 'Name' => 'A'], ['Id' => 2, 'Name' => 'B']]]]);
$assert(count($records) === 2, 'Nested Clinicorp list envelopes should be normalized.');
$assert(Payload::first(['FULLNAME' => 'Dra. Ana'], 'FullName') === 'Dra. Ana', 'Payload keys should have a case-insensitive fallback.');
$single = Payload::record(['Data' => ['AppointmentId' => 55, 'PatientName' => 'Envelope Test']]);
$assert(($single['AppointmentId'] ?? null) === 55, 'Single-record payloads should unwrap known Clinicorp envelopes.');

$wrappedTransport = (new FakeTransport())->queue(
    new Response(200, '{"Data":{"Id":77,"PatientName":"Wrapped Appointment"}}'),
    new Response(200, '{"Data":{"Id":78,"Status":"created"}}'),
    new Response(200, '{"Data":{"PatientId":99,"Name":"Wrapped Patient"}}')
);
$wrappedClient = ClinicorpClient::make('api-user', 'token', 'subscriber', transport: $wrappedTransport);
$wrappedAppointment = $wrappedClient->appointments()->get(77, 'code-link');
$assert($wrappedAppointment->id === 77 && $wrappedAppointment->patientName === 'Wrapped Appointment', 'Appointment resource should unwrap a known single-record envelope.');
$wrappedOnline = $wrappedClient->appointments()->createOnlineScheduling(new CreateOnlineSchedulingData('Wrapped', '2026-08-12'));
$assert($wrappedOnline->id === 78 && $wrappedOnline->status === 'created', 'Online scheduling result should unwrap a known single-record envelope.');
$wrappedPatient = $wrappedClient->patients()->get(99);
$assert($wrappedPatient->id === 99 && $wrappedPatient->name === 'Wrapped Patient', 'Patient resource should unwrap a known single-record envelope.');

$transport = (new FakeTransport())->queue(
    new Response(200, '{"Results":[{"ProcedureId":"PROC-1","ProcedureName":"Consulta","Description":"Consulta inicial"}]}'),
    new Response(200, '{"Items":[{"Id":"ORTO","Description":"Ortodontia"}]}')
);
$client = ClinicorpClient::make('api-user', 'token', 'subscriber', transport: $transport);
$procedures = $client->procedures()->list();
$specialties = $client->procedures()->specialties();
$assert(count($procedures) === 1 && $procedures[0]->id === 'PROC-1' && $procedures[0]->name === 'Consulta', 'Procedure list should return typed records.');
$assert($procedures[0]->raw['Description'] === 'Consulta inicial', 'Procedure raw payload should be preserved.');
$assert($specialties[0]->id === 'ORTO' && $specialties[0]->name === 'Ortodontia', 'Specialties should be typed.');

$professional = Professional::fromArray(['Professional_PersonId' => 91, 'FullName' => 'Dra. Teste']);
$assert($professional->id === 91 && $professional->name === 'Dra. Teste', 'Professional aliases should support observed response variants.');

$emptyAppointments = new AppointmentCollection([]);
$assert($emptyAppointments->isEmpty() && $emptyAppointments->first() === null && count($emptyAppointments) === 0, 'Appointment collection helpers should model empty collections.');
try { new AppointmentCollection([new stdClass()]); throw new RuntimeException('Expected typed appointment collection validation.'); } catch (\Kelver\Clinicorp\Exceptions\ValidationException) {}
try { new ScheduleOccupationCollection([new stdClass()]); throw new RuntimeException('Expected typed occupation collection validation.'); } catch (\Kelver\Clinicorp\Exceptions\ValidationException) {}
$oneAppointment = Appointment::fromArray(['Id' => 10]);
$appointmentCollection = new AppointmentCollection([$oneAppointment]);
$assert(! $appointmentCollection->isEmpty() && $appointmentCollection->first() === $oneAppointment && iterator_to_array($appointmentCollection) === [$oneAppointment], 'Appointment collection should be iterable and expose first item.');
$occupation = ScheduleOccupation::fromArray(['TotalEvent' => 1]);
$occupationCollection = new ScheduleOccupationCollection([$occupation]);
$assert(! $occupationCollection->isEmpty() && $occupationCollection->first() === $occupation && count($occupationCollection) === 1, 'Occupation collection helpers should be consistent.');

$appointment = Appointment::fromArray(['Schedule_ID' => 44, 'Professional_PersonId' => 91, 'PatientName' => 'Paciente Sintético']);
$assert($appointment->id === 44 && $appointment->dentistPersonId === 91, 'Appointment should resolve observed ID aliases.');
$user = User::fromArray(['UserId' => 'USR-91', 'FullName' => 'Usuário Teste']);
$assert($user->id === 'USR-91' && $user->name === 'Usuário Teste', 'User DTO should preserve observed id/name aliases.');

$shape = SchemaInspector::describe(['PatientName' => 'Sensitive Name', 'nested' => ['Email' => 'sensitive@example.test', 'Age' => 30], 'items' => [['Document' => '12345678900', 'Active' => true]]]);
$shapeJson = json_encode($shape, JSON_THROW_ON_ERROR);
$assert(str_contains($shapeJson, 'PatientName') && str_contains($shapeJson, 'string'), 'Schema inspector should keep field names and types.');
$assert(! str_contains($shapeJson, 'Sensitive Name') && ! str_contains($shapeJson, 'sensitive@example.test') && ! str_contains($shapeJson, '12345678900'), 'Schema inspector must never retain values.');
$dynamicShape = json_encode(SchemaInspector::describe(['550e8400-e29b-41d4-a716-446655440000' => ['Status' => 'ok'], 'normalField' => true]), JSON_THROW_ON_ERROR);
$assert(! str_contains($dynamicShape, '550e8400-e29b-41d4-a716-446655440000') && str_contains($dynamicShape, 'normalField'), 'Schema inspector must mask dynamic-looking keys only.');

$transport = (new FakeTransport())->queue(new Response(401, '<html>private upstream page</html>'), new Response(429, 'rate limited'), new Response(200, 'not-json'));
$client = ClinicorpClient::make('api-user', 'token', transport: $transport);
try { $client->groups()->subscribers(); throw new RuntimeException('Expected AuthenticationException.'); } catch (AuthenticationException $exception) {
    $assert($exception->status === 401 && $exception->payload === null && ! str_contains($exception->getMessage(), 'private upstream page'), 'Non-JSON auth errors should remain safe.');
}
try { $client->groups()->subscribers(); throw new RuntimeException('Expected RateLimitException.'); } catch (RateLimitException $exception) {
    $assert($exception->status === 429 && $exception->payload === null, 'Non-JSON rate-limit errors should keep status without body.');
}
try { $client->groups()->subscribers(); throw new RuntimeException('Expected TransportException.'); } catch (TransportException) {}

$transport = (new FakeTransport())->queue(new Response(500, '{"Error":{"nested":"code"},"Message":["unexpected"],"PatientName":"Sensitive"}'));
$client = ClinicorpClient::make('api-user', 'token', transport: $transport);
try { $client->groups()->subscribers(); throw new RuntimeException('Expected ApiException.'); } catch (\Kelver\Clinicorp\Exceptions\ApiException $exception) {
    $assert($exception->status === 500 && $exception->clinicorpError === null, 'Malformed error metadata must not hide HTTP status.');
    $assert($exception->getMessage() === 'Clinicorp API returned HTTP 500.', 'Malformed upstream messages should use stable fallback.');
    $assert(($exception->payload['PatientName'] ?? null) === '[REDACTED]' && ($exception->payload['Message'] ?? null) === '[REDACTED]', 'Malformed errors must retain only sanitized payloads.');
}

$transport = (new FakeTransport())->queue(new Response(422, '{"Error":"Patient John Doe failed","Message":"Patient John Doe / john@example.test","safeUrl":"https://example.test/private","safeDigits":"5521999999999"}'));
$client = ClinicorpClient::make('api-user', 'token', transport: $transport);
try { $client->groups()->subscribers(); throw new RuntimeException('Expected ApiException.'); } catch (\Kelver\Clinicorp\Exceptions\ApiException $exception) {
    $assert($exception->clinicorpError === null && $exception->getMessage() === 'Clinicorp API returned HTTP 422.', 'Free-text upstream errors must not become public metadata.');
    $assert(($exception->payload['Message'] ?? null) === '[REDACTED]' && ($exception->payload['safeUrl'] ?? null) === '[REDACTED]' && ($exception->payload['safeDigits'] ?? null) === '[REDACTED]', 'Unknown-key sensitive values must be redacted.');
}

fwrite(STDOUT, "Core typing compatibility tests passed.\n");
