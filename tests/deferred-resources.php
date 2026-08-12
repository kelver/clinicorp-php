<?php

declare(strict_types=1);

require __DIR__.'/bootstrap.php';

use Kelver\Clinicorp\ClinicorpClient;
use Kelver\Clinicorp\DTO\Common\DateRange;
use Kelver\Clinicorp\DTO\CRM\CreateLeadData;
use Kelver\Clinicorp\DTO\Migration\CreateConnectionMigrationData;
use Kelver\Clinicorp\DTO\Migration\CreateFileMigrationData;
use Kelver\Clinicorp\DTO\Payment\HealthInsuranceClaimsQuery;
use Kelver\Clinicorp\DTO\Payment\PaymentListQuery;
use Kelver\Clinicorp\DTO\Sales\EstimatesAndConversionQuery;
use Kelver\Clinicorp\DTO\Sales\RevenueBySpecialtyQuery;
use Kelver\Clinicorp\Exceptions\ValidationException;
use Kelver\Clinicorp\Http\Response;
use Kelver\Clinicorp\Tests\Support\FakeTransport;

$assert = static function (bool $condition, string $message): void {
    if (! $condition) {
        throw new RuntimeException($message);
    }
};

$expectValidation = static function (callable $callback, string $message) use ($assert): void {
    try {
        $callback();
    } catch (ValidationException) {
        return;
    }

    $assert(false, $message);
};

$compatibilityManifest = json_decode(
    file_get_contents(dirname(__DIR__).'/resources/deferred-compat-api.json'),
    true,
    512,
    JSON_THROW_ON_ERROR,
);

$assertParameters = static function (
    ReflectionFunctionAbstract $reflection,
    array $expectedNames,
    int $expectedRequired,
    string $label,
) use ($assert): void {
    $actualNames = array_map(
        static fn (ReflectionParameter $parameter): string => $parameter->getName(),
        $reflection->getParameters(),
    );

    $assert($actualNames === $expectedNames, $label.' parameter names/order changed.');
    $assert(
        $reflection->getNumberOfRequiredParameters() === $expectedRequired,
        $label.' required-parameter count changed.',
    );
};

foreach ($compatibilityManifest['methods'] ?? [] as $class => $methods) {
    $assert(is_string($class) && class_exists($class), 'Deferred compatibility Resource does not load.');
    foreach ($methods as $method => $contract) {
        $assert(is_string($method) && method_exists($class, $method), "Deferred compatibility method missing: {$class}::{$method}.");
        $reflection = new ReflectionMethod($class, $method);
        $assertParameters(
            $reflection,
            $contract['parameters'] ?? [],
            $contract['required'] ?? -1,
            "{$class}::{$method}",
        );
    }
}

foreach ($compatibilityManifest['constructors'] ?? [] as $class => $contract) {
    $assert(is_string($class) && class_exists($class), 'Deferred compatibility DTO does not load.');
    $constructor = (new ReflectionClass($class))->getConstructor();
    $assert($constructor !== null, "Deferred compatibility constructor missing: {$class}.");
    $assertParameters(
        $constructor,
        $contract['parameters'] ?? [],
        $contract['required'] ?? -1,
        "{$class}::__construct",
    );
}

$range = new DateRange('2026-08-01', '2026-08-31');

// New Payment query objects are intentionally stricter than the historical
// argument-based APIs, while valid input must serialize identically.
$paymentQuery = new PaymentListQuery(
    range: $range,
    dateType: 'postDate',
    amountWithDiscounts: true,
    includeTotalAmount: true,
);
$assert($paymentQuery->toQuery('subscriber') === [
    'subscriber_id' => 'subscriber',
    'from' => '2026-08-01',
    'to' => '2026-08-31',
    'date_type' => 'postDate',
    'get_amount_with_discounts' => 'X',
    'include_total_amount' => 'X',
], 'PaymentListQuery must preserve the observed payment query contract.');
$assert(
    ! array_key_exists('date_type', (new PaymentListQuery($range, '   '))->toQuery('subscriber')),
    'Typed PaymentListQuery should omit whitespace-only date type.',
);

$claimsQuery = new HealthInsuranceClaimsQuery($range, 'OPEN');
$assert($claimsQuery->toQuery('subscriber') === [
    'subscriber_id' => 'subscriber',
    'from' => '2026-08-01',
    'to' => '2026-08-31',
    'type' => 'OPEN',
], 'HealthInsuranceClaimsQuery must preserve the observed reconciliation query contract.');
$expectValidation(
    static fn () => new HealthInsuranceClaimsQuery($range, '   '),
    'Typed claims query must reject whitespace-only reconciliation type.',
);

// New Sales query objects normalize whitespace and validate required IDs.
$conversionQuery = new EstimatesAndConversionQuery($range, 'CLINIC-1', 'month');
$assert($conversionQuery->toQuery('subscriber') === [
    'subscriber_id' => 'subscriber',
    'from' => '2026-08-01',
    'to' => '2026-08-31',
    'business_id' => 'CLINIC-1',
    'group_by' => 'month',
], 'Sales estimates/conversion query must preserve business_id and group_by casing.');
$assert(
    ! array_key_exists('group_by', (new EstimatesAndConversionQuery($range, 'CLINIC-1', '   '))->toQuery('subscriber')),
    'Typed sales query should omit whitespace-only groupBy.',
);
$expectValidation(
    static fn () => new EstimatesAndConversionQuery($range, '   '),
    'Typed sales query must reject whitespace-only clinic ID.',
);

$revenueQuery = new RevenueBySpecialtyQuery($range, 'CLINIC-1', 'PATIENT-1');
$assert($revenueQuery->toQuery('subscriber') === [
    'subscriber_id' => 'subscriber',
    'from' => '2026-08-01',
    'to' => '2026-08-31',
    'businessId' => 'CLINIC-1',
    'patientId' => 'PATIENT-1',
], 'Revenue-by-specialty query must preserve observed camelCase optional IDs.');
$assert(
    (new RevenueBySpecialtyQuery($range, '   ', '   '))->toQuery('subscriber') === [
        'subscriber_id' => 'subscriber',
        'from' => '2026-08-01',
        'to' => '2026-08-31',
    ],
    'Typed revenue query should omit whitespace-only optional IDs.',
);

// Published CRM/Migration DTOs keep their historical exact-empty semantics.
$lead = new CreateLeadData(
    name: 'Synthetic Lead',
    boardName: 'Board Exact Name',
    campaignId: 'CAMPAIGN-1',
);
$assert($lead->toPayload('subscriber') === [
    'subscriber_id' => 'subscriber',
    'Name' => 'Synthetic Lead',
    'BoardName' => 'Board Exact Name',
    'campaignId' => 'CAMPAIGN-1',
], 'CRM lead serialization must retain current observed fields and historical campaignId.');
$legacyWhitespaceLead = new CreateLeadData(name: 'Synthetic Lead', email: '   ');
$assert(
    ($legacyWhitespaceLead->toPayload('subscriber')['Email'] ?? null) === '   ',
    'Published CreateLeadData must preserve historical non-empty-string serialization, including whitespace.',
);

$fileMigration = new CreateFileMigrationData(
    fileName: 'synthetic-backup.sql',
    databaseType: '',
    migrationType: 'Full',
);
$assert($fileMigration->toPayload('subscriber') === [[
    'SubscriptionId' => 'subscriber',
    'DataAccess' => [
        'FileName' => 'synthetic-backup.sql',
        'MigrationType' => 'Full',
    ],
]], 'File migration must continue omitting exact-empty optional metadata.');
$legacyWhitespaceMigration = new CreateFileMigrationData(
    fileName: 'synthetic-backup.sql',
    databaseType: '   ',
);
$assert(
    ($legacyWhitespaceMigration->toPayload('subscriber')[0]['DataAccess']['DatabaseType'] ?? null) === '   ',
    'Published CreateFileMigrationData must preserve historical whitespace serialization.',
);

$connectionMigration = new CreateConnectionMigrationData(
    databaseType: 'MySQL',
    migrationType: 'Full',
    host: 'db.example.test',
    database: 'synthetic_db',
    user: 'synthetic_user',
    password: 'synthetic_password',
);
$connectionPayload = $connectionMigration->toPayload('subscriber');
$assert($connectionPayload[0]['SubscriptionId'] === 'subscriber', 'Connection migration must preserve subscriber context.');
$assert($connectionPayload[0]['DataAccess']['Host'] === 'db.example.test', 'Connection migration must preserve host casing/field mapping.');
$assert($connectionPayload[0]['DataAccess']['Password'] === 'synthetic_password', 'Connection migration must preserve explicitly supplied password in the outbound payload.');

// Valid inputs must be identical between legacy and additive query-object APIs.
$paymentTransport = (new FakeTransport())->queue(
    new Response(200, '[]'),
    new Response(200, '[]'),
    new Response(200, '[]'),
    new Response(200, '[]'),
);
$paymentClient = ClinicorpClient::make('u', 't', 'subscriber', transport: $paymentTransport);
$paymentClient->payments()->list($range, 'postDate', true, true);
$paymentClient->payments()->listWithQuery($paymentQuery);
$paymentClient->payments()->healthInsuranceClaims($range, 'OPEN');
$paymentClient->payments()->healthInsuranceClaimsWithQuery($claimsQuery);
$assert(
    $paymentTransport->requests[0]->query === $paymentTransport->requests[1]->query,
    'Legacy payment list and typed-query variant must serialize valid input identically.',
);
$assert(
    $paymentTransport->requests[2]->query === $paymentTransport->requests[3]->query,
    'Legacy claims method and typed-query variant must serialize valid input identically.',
);

$salesTransport = (new FakeTransport())->queue(
    new Response(200, '[]'),
    new Response(200, '[]'),
    new Response(200, '[]'),
    new Response(200, '[]'),
);
$salesClient = ClinicorpClient::make('u', 't', 'subscriber', transport: $salesTransport);
$salesClient->sales()->estimatesAndConversion($range, 'CLINIC-1', 'month');
$salesClient->sales()->estimatesAndConversionWithQuery($conversionQuery);
$salesClient->sales()->revenueBySpecialty($range, 'CLINIC-1', 'PATIENT-1');
$salesClient->sales()->revenueBySpecialtyWithQuery($revenueQuery);
$assert(
    $salesTransport->requests[0]->query === $salesTransport->requests[1]->query,
    'Legacy estimates/conversion and typed-query variant must serialize valid input identically.',
);
$assert(
    $salesTransport->requests[2]->query === $salesTransport->requests[3]->query,
    'Legacy revenue-by-specialty and typed-query variant must serialize valid input identically.',
);

// Borderline legacy behavior is explicitly frozen rather than tightened by the
// new value objects. New code can opt into stricter behavior through *WithQuery.
$legacyPaymentTransport = (new FakeTransport())->queue(
    new Response(200, '[]'),
    new Response(200, '[]'),
);
$legacyPaymentClient = ClinicorpClient::make('u', 't', 'subscriber', transport: $legacyPaymentTransport);
$legacyPaymentClient->payments()->list($range, '   ');
$legacyPaymentClient->payments()->healthInsuranceClaims($range, '   ');
$assert(
    ($legacyPaymentTransport->requests[0]->query['date_type'] ?? null) === '   ',
    'Legacy payment list must preserve historical whitespace dateType behavior.',
);
$assert(
    ($legacyPaymentTransport->requests[1]->query['type'] ?? null) === '   ',
    'Legacy claims method must preserve historical whitespace type behavior.',
);

$legacySalesTransport = (new FakeTransport())->queue(
    new Response(200, '[]'),
    new Response(200, '[]'),
);
$legacySalesClient = ClinicorpClient::make('u', 't', 'subscriber', transport: $legacySalesTransport);
$legacySalesClient->sales()->estimatesAndConversion($range, '   ', '   ');
$legacySalesClient->sales()->revenueBySpecialty($range, '   ', '   ');
$assert(
    ($legacySalesTransport->requests[0]->query['business_id'] ?? null) === '   '
        && ($legacySalesTransport->requests[0]->query['group_by'] ?? null) === '   ',
    'Legacy estimates/conversion must preserve historical whitespace serialization.',
);
$assert(
    ($legacySalesTransport->requests[1]->query['businessId'] ?? null) === '   '
        && ($legacySalesTransport->requests[1]->query['patientId'] ?? null) === '   ',
    'Legacy revenue method must preserve historical whitespace optional-ID serialization.',
);

$crmTransport = (new FakeTransport())->queue(new Response(200, '{}'));
$crmClient = ClinicorpClient::make('u', 't', 'subscriber', transport: $crmTransport);
$crmClient->crm()->addLead($lead);
$assert($crmTransport->lastRequest()->json === $lead->toPayload('subscriber'), 'CRM Resource must delegate to CreateLeadData without remapping drift.');

$migrationTransport = (new FakeTransport())->queue(
    new Response(200, '{}'),
    new Response(200, '{}'),
);
$migrationClient = ClinicorpClient::make('u', 't', 'subscriber', transport: $migrationTransport);
$migrationClient->migrations()->uploadUrl('synthetic-backup.sql');
$migrationClient->migrations()->getUploadUrl('synthetic-backup.sql');
$assert(
    $migrationTransport->requests[0]->json === $migrationTransport->requests[1]->json,
    'Legacy uploadUrl() and preferred getUploadUrl() alias must serialize identically.',
);
$expectValidation(
    static fn () => $migrationClient->migrations()->getUploadUrl('   '),
    'Whitespace-only migration file name must fail before HTTP.',
);
$assert(count($migrationTransport->requests) === 2, 'Invalid migration upload URL request must not reach transport.');

fwrite(STDOUT, "Deferred resource compatibility tests passed.\n");
