<?php

declare(strict_types=1);

require __DIR__.'/bootstrap.php';

use Kelver\Clinicorp\ClinicorpClient;
use Kelver\Clinicorp\Exceptions\ApiException;
use Kelver\Clinicorp\Exceptions\AuthenticationException;
use Kelver\Clinicorp\Exceptions\ConfigurationException;
use Kelver\Clinicorp\Exceptions\RateLimitException;
use Kelver\Clinicorp\Exceptions\UnexpectedResponseException;
use Kelver\Clinicorp\Exceptions\ValidationException;
use Kelver\Clinicorp\Http\Response;
use Kelver\Clinicorp\Requests\FileUpload;
use Kelver\Clinicorp\Tests\Support\FakeTransport;

$tests = 0;
$assert = static function (bool $condition, string $message) use (&$tests): void {
    $tests++;
    if (! $condition) {
        throw new RuntimeException($message);
    }
};
$throws = static function (string $class, callable $callback, string $message) use ($assert): Throwable {
    try {
        $callback();
    } catch (Throwable $exception) {
        $assert($exception instanceof $class, $message.' (got '.$exception::class.')');

        return $exception;
    }
    throw new RuntimeException($message);
};
$client = static function (?string $subscriber, Response ...$responses): array {
    $transport = (new FakeTransport())->queue(...$responses);

    return [ClinicorpClient::make('user', 'token', $subscriber, transport: $transport), $transport];
};
$ok = static fn (string $body): Response => new Response(200, $body);

// Subscriber context
[$c, $t] = $client(null, $ok('[]'));
$c->appointments()->list('2026-01-01', '2026-01-31');
$assert(! isset($t->lastRequest()->query['subscriber_id']), 'Agenda list must work without a subscriber.');
$throws(ConfigurationException::class, static fn () => $c->businesses()->list(), 'Required subscriber must be configured.');

// Flags and empty strings
$assert(! isset($t->lastRequest()->query['includeCanceled']), 'Disabled flags are omitted.');
[$c, $t] = $client('sub', $ok('{"PatientId":1}'));
$c->patients()->update(patientId: '12', email: '');
$assert($t->lastRequest()->json === ['subscriber_id' => 'sub', 'PatientId' => 12, 'Email' => ''], 'Update sends only provided fields; empty string clears.');

// Wire types follow the contract
[$c, $t] = $client('sub', $ok('[]'), $ok('{"success":true}'));
$c->appointments()->cancel(99);
$assert($t->lastRequest()->json['id'] === '99', 'cancel_appointment declares id as a string.');
$c->products()->createOrder('12345678901234', 'O-1', '2026-01-01', [new Kelver\Clinicorp\Requests\ProductOrderItem('c', 'n', 1, 2.5, Kelver\Clinicorp\Enums\UnitOfMeasurement::Un)]);
$assert($t->lastRequest()->json['clinic'] === '12345678901234', 'Clinic document number stays a string.');

// Franchise operations target the given unit, not the authenticated subscriber
[$c, $t] = $client('account', $ok('{}'));
$c->franchise()->createGoal('unit', 'total_revenue_financial', 50000, from: '2026-01-01', to: '2026-01-31');
$assert($t->lastRequest()->json === ['subscriber_id' => 'unit', 'Name' => 'total_revenue_financial', 'From' => 20260101, 'To' => 20260131, 'total_revenue_financial' => 50000], 'Goals carry the target under the goal type.');
[$c, $t] = $client('account', $ok('{}'), $ok('[]'), $ok('[]'), $ok('[{"month":"January","Orthodontics":100}]'));
$c->franchise()->updateGoal(1, 'unit', 'total_revenue_financial', 10);
$assert($t->lastRequest()->json['Franchise'] === 'X' && $t->lastRequest()->json['New'] === 'X', 'Updating keeps the franchise marks by default.');
$c->appointments()->changeStatus([1, 2, 3], 9);
$assert($t->lastRequest()->query['id'] === '1,2,3', 'Several appointments are sent as a comma-separated list.');
$c->appointments()->changeStatus(['5'], 9);
$assert($t->lastRequest()->query['id'] === 5, 'A single appointment is sent as a number.');
$assert($c->sales()->revenueBySpecialty('2026-01-01', '2026-01-31')[0]->revenueByExpertise === ['Orthodontics' => 100], 'Specialties arrive as dynamic keys.');

// Responses
[$c] = $client('sub', $ok('[]'), $ok('[]'), $ok('"PatientNameAlreadyExists"'), $ok('{"Result":"Refused"}'), $ok(''), $ok('{"id":5,"Status":"x"}'));
$assert($c->appointments()->cancel(1) === [], 'An empty list means nothing was affected.');
$assert($c->patients()->get(1) === null, 'An empty patient lookup is null.');
$refused = $throws(UnexpectedResponseException::class, static fn () => $c->appointments()->create(), 'A scalar outcome is not success.');
$assert($refused->result === 'PatientNameAlreadyExists' && $refused->writeOperation, 'The upstream outcome is preserved.');
$refused = $throws(UnexpectedResponseException::class, static fn () => $c->appointments()->create(), 'An unknown object is not success.');
$assert($refused->result === 'Refused', 'The outcome token is extracted from a single-field object.');
$throws(UnexpectedResponseException::class, static fn () => $c->businesses()->list(), 'An empty body is not an empty list.');
$assert($c->appointments()->create()[0]->id === 5, 'A single documented record is accepted as a list of one.');

[$c] = $client('sub', $ok('[]'));
$assert($c->groups()->subscribers() === [], 'A non-franchise account has no units.');

// Shapes real accounts answer where the contract documents something else
$months = '[{"month":"2026-11","in":1,"Goal":1,"ScheduledTotal":1,"totalDebitAmount":1},{"month":"2026-12","in":2,"Goal":2,"ScheduledTotal":2,"totalDebitAmount":2}]';
[$c] = $client(
    'sub',
    $ok('{"list":[{"id":1},{"id":2}]}'),
    $ok('{"list":[]}'),
    $ok('{"listClaim":[{"id":1}]}'),
    $ok('{"table-a":[{"id":1}],"table-b":[{"id":2}]}'),
    $ok($months), $ok($months), $ok($months), $ok($months),
    $ok('{"Errors":["refused"]}'),
    $ok('{"Message":"refused"}'),
);
$assert(count($c->appointments()->statuses()) === 2, 'Statuses wrapped in list.');
$assert($c->users()->list() === [], 'Empty wrapped list.');
$assert(count($c->payments()->healthInsuranceClaims('2026-01-01', '2026-01-31', Kelver\Clinicorp\Enums\ClaimStatusFilter::All)) === 1, 'Claims wrapped in listClaim.');
$assert(count($c->procedures()->list()) === 2, 'Procedures wrapped in account-specific keys.');
$assert(count($c->appointments()->info('2026-11-01', '2026-12-31')) === 2, 'Agenda indicators per month.');
$assert($c->operational()->missGoals('2026-11-01', '2026-12-31')[1]->goal === 2.0, 'Miss goals per month.');
$assert($c->financial()->cashFlow('2026-11-01', '2026-12-31', 1)[0]->in === 1.0, 'Cash flow per month.');
$assert(count($c->financial()->payments('2026-11-01', '2026-12-31', 1)) === 2, 'Payment totals per month.');
$throws(UnexpectedResponseException::class, static fn () => $c->procedures()->list(), 'A wrapped refusal is not a list.');
$throws(UnexpectedResponseException::class, static fn () => $c->users()->list(), 'An unknown wrapper is not a list.');

[$c] = $client('sub', $ok('[{"from":"a","to":"b","Goal":1}]'), $ok('[{"From":"c","To":"d"}]'), $ok('[{"from":"e","to":"f","month":"m"}]'));
$goal = $c->operational()->missGoals('2026-01-01', '2026-01-31')[0];
$assert([$goal->from, $goal->to] === ['a', 'b'], 'Lowercase period on goals.');
$goal = $c->operational()->salesGoals('2026-01-01', '2026-01-31')[0];
$assert([$goal->from, $goal->to] === ['c', 'd'], 'Documented spelling still works.');
$row = $c->appointments()->occupation('2026-01-01', '2026-01-31', 1)[0];
$assert([$row->from, $row->to] === ['e', 'f'], 'Occupancy period seen on real accounts.');

// Local validation happens before HTTP
[$c, $t] = $client('sub');
$throws(ValidationException::class, static fn () => $c->patients()->search(), 'Search needs a filter.');
$throws(ValidationException::class, static fn () => $c->patients()->get(' '), 'Blank identifiers are rejected.');
$throws(ValidationException::class, static fn () => $c->files()->upload(), 'Upload needs items.');
$throws(ValidationException::class, static fn () => $c->businesses()->availableTimes(1, 2, '', '2026-01-01'), 'Required dates cannot be blank.');
$throws(ValidationException::class, static fn () => (new FileUpload('', Kelver\Clinicorp\Enums\UploadDestination::PersonFile))->toArray(), 'Upload URL cannot be blank.');
$assert($t->requests === [], 'Nothing reached the transport.');

// HTTP errors
[$c] = $client('sub', new Response(401, '{"Error":"AUTH"}'), new Response(429, '{"Error":"RATE"}', ['retry-after' => '3']), new Response(400, '{"Error":12,"Message":"person@example.test"}'));
$throws(AuthenticationException::class, static fn () => $c->businesses()->list(), '401 is authentication.');
$limit = $throws(RateLimitException::class, static fn () => $c->businesses()->list(), '429 is rate limit.');
$assert($limit->retryAfterSeconds === 3, 'Retry-After is preserved.');
$error = $throws(ApiException::class, static fn () => $c->businesses()->list(), '400 is an API error.');
$assert($error->payload['Message'] === '[REDACTED]', 'Error payloads are redacted.');

// Personal data is hidden from stack traces
foreach (glob(dirname(__DIR__).'/src/{Resources,Requests}/*.php', GLOB_BRACE) as $file) {
    $class = 'Kelver\\Clinicorp\\'.basename(dirname($file)).'\\'.basename($file, '.php');
    foreach ((new ReflectionClass($class))->getMethods() as $method) {
        foreach ($method->getParameters() as $parameter) {
            if (preg_match('/^(patientName|mobilePhone|email|otherDocumentId|documentId|password|host|user|patientId|url)$/', $parameter->getName()) === 1) {
                $assert($parameter->getAttributes(SensitiveParameter::class) !== [], "{$class}::{$method->getName()} \${$parameter->getName()} must be sensitive.");
            }
        }
    }
}

echo "Behavior tests passed: {$tests} assertions.\n";
