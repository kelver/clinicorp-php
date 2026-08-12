<?php

declare(strict_types=1);

require __DIR__.'/bootstrap.php';

use Kelver\Clinicorp\ClinicorpClient;
use Kelver\Clinicorp\DTO\Appointment\AvailableTimesQuery;
use Kelver\Clinicorp\DTO\Appointment\CreateAppointmentData;
use Kelver\Clinicorp\DTO\Appointment\CreateOnlineSchedulingData as CreateOnlineAppointmentData;
use Kelver\Clinicorp\DTO\Appointment\ListAppointmentsQuery;
use Kelver\Clinicorp\DTO\Appointment\OnlineAvailableDaysQuery;
use Kelver\Clinicorp\DTO\Appointment\OnlineAvailableTimesQuery;
use Kelver\Clinicorp\DTO\Appointment\ScheduleOccupationQuery;
use Kelver\Clinicorp\DTO\Common\DateRange;
use Kelver\Clinicorp\DTO\CRM\CreateLeadData;
use Kelver\Clinicorp\DTO\File\UploadFileData;
use Kelver\Clinicorp\DTO\Migration\CreateFileMigrationData;
use Kelver\Clinicorp\DTO\Patient\CreatePatientData;
use Kelver\Clinicorp\DTO\Patient\PatientEstimateTotalsQuery;
use Kelver\Clinicorp\DTO\Product\CreateProductOrderData;
use Kelver\Clinicorp\DTO\Product\ProductOrderItem;
use Kelver\Clinicorp\Exceptions\ApiException;
use Kelver\Clinicorp\Exceptions\AuthenticationException;
use Kelver\Clinicorp\Exceptions\ConfigurationException;
use Kelver\Clinicorp\Exceptions\RateLimitException;
use Kelver\Clinicorp\Exceptions\ValidationException;
use Kelver\Clinicorp\Http\Response;
use Kelver\Clinicorp\Tests\Support\FakeTransport;

$tests = [];
$test = static function (string $name, callable $callback) use (&$tests): void {
    $tests[$name] = $callback;
};
$assert = static function (bool $condition): void {
    if (! $condition) {
        throw new RuntimeException('Assertion failed');
    }
};

$test('list appointments sends auth, subscriber, clinic and normalized dates', function () use ($assert): void {
    $transport = (new FakeTransport())->queue(new Response(200, '[]'));
    $client = ClinicorpClient::make('user', 'token', 'subscriber', transport: $transport);
    $client->appointments()->list(new ListAppointmentsQuery('2026-08-01', '2026-08-02', 3));

    $request = $transport->requests[0];
    $assert($request->method === 'GET');
    $assert($request->url === 'https://api.clinicorp.com/rest/v1/appointment/list');
    $assert($request->query === [
        'subscriber_id' => 'subscriber',
        'from' => '2026-08-01',
        'to' => '2026-08-02',
        'businessId' => 3,
    ]);
    $assert(($request->headers['Authorization'] ?? null) === 'Basic '.base64_encode('user:token'));
});

$test('create appointment maps exact Clinicorp field names and omits subscriber', function () use ($assert): void {
    $transport = (new FakeTransport())->queue(new Response(200, '{"id":55,"PatientName":"Synthetic"}'));
    $client = ClinicorpClient::make('user', 'token', 'subscriber', transport: $transport);

    $client->appointments()->create(new CreateAppointmentData(
        patientName: 'Synthetic',
        date: '2026-08-15T10:00:00-04:00',
        fromTime: '10:00',
        toTime: '10:30',
        clinicId: 3,
        dentistId: 9,
    ));

    $body = $transport->requests[0]->json;
    $assert($transport->requests[0]->method === 'POST');
    $assert($body['PatientName'] === 'Synthetic');
    $assert($body['date'] === '2026-08-15');
    $assert($body['Clinic_BusinessId'] === 3);
    $assert($body['Dentist_PersonId'] === 9);
    $assert(! array_key_exists('subscriber_id', $body));
});

$test('internal availability follows recent contract and omits subscriber', function () use ($assert): void {
    $transport = (new FakeTransport())->queue(new Response(200, '[]'));
    $client = ClinicorpClient::make('u', 't', 'sub', transport: $transport);
    $client->appointments()->availableTimes(new AvailableTimesQuery(4, 7, '2026-08-20', '2026-08-21'));
    $query = $transport->requests[0]->query;
    $assert($transport->requests[0]->url === 'https://api.clinicorp.com/rest/v1/business/list_available_times');
    $assert($query['professionalId'] === 4 && $query['clinicId'] === 7);
    $assert($query['fromDate'] === '20260820' && $query['toDate'] === '20260821');
    $assert(! array_key_exists('subscriber_id', $query));
});

$test('appointment read and public availability use exact current query names', function () use ($assert): void {
    $transport = (new FakeTransport())
        ->queue(new Response(200, '{}'))
        ->queue(new Response(200, '[]'))
        ->queue(new Response(200, '[]'));
    $client = ClinicorpClient::make('u', 't', 'sub', transport: $transport);

    $client->appointments()->get(77, 'public-code');
    $client->appointments()->availableDays(new OnlineAvailableDaysQuery('public-code', '2026-08-01', '2026-08-31'));
    $client->appointments()->onlineAvailableTimes(new OnlineAvailableTimesQuery('public-code', '2026-08-09'));

    $assert($transport->requests[0]->query === [
        'subscriber_id' => 'sub',
        'code_link' => 'public-code',
        'id' => 77,
    ]);
    $assert($transport->requests[1]->query['subscriber_id'] === 'sub');
    $assert($transport->requests[1]->query['code_link'] === 'public-code');
    $assert($transport->requests[1]->query['from'] === '2026-08-01');
    $assert($transport->requests[2]->query['subscriber_id'] === 'sub');
    $assert($transport->requests[2]->query['code_link'] === 'public-code');
    $assert($transport->requests[2]->query['date'] === '2026-08-09');
});

$test('appointment mutations use exact write safety contracts', function () use ($assert): void {
    $transport = (new FakeTransport())
        ->queue(new Response(200, '{}'))
        ->queue(new Response(200, '{}'))
        ->queue(new Response(200, '{}'));
    $client = ClinicorpClient::make('u', 't', 'sub', transport: $transport);

    $client->appointments()->confirm(100);
    $client->appointments()->cancel(101);
    $client->appointments()->changeStatus(102, 3);

    $assert($transport->requests[0]->json === ['subscriber_id' => 'sub', 'id' => 100]);
    $assert($transport->requests[1]->json === ['subscriber_id' => 'sub', 'id' => 101]);
    $assert($transport->requests[2]->query === ['id' => 102, 'status_id' => 3]);
});

$test('appointment status category occupation and online result are typed without losing raw', function () use ($assert): void {
    $transport = (new FakeTransport())
        ->queue(new Response(200, '[{"id":1,"description":"Confirmed"}]'))
        ->queue(new Response(200, '[{"id":2,"description":"Return","color":"#ffffff"}]'))
        ->queue(new Response(200, '[{"TotalValidScheduleTime":480,"TotalAppointmentTime":120,"TotalEvent":4,"TotalUnavailableTime":60,"ScheduleOccupation":25}]'))
        ->queue(new Response(200, '{"id":90,"Status":"created","PatientName":"Online"}'));
    $client = ClinicorpClient::make('u', 't', 'sub', transport: $transport);

    $statuses = $client->appointments()->statuses();
    $categories = $client->appointments()->categories();
    $occupation = $client->appointments()->occupation(new ScheduleOccupationQuery('2026-08-01', '2026-08-31'));
    $online = $client->appointments()->createOnlineScheduling(new CreateOnlineAppointmentData(
        patientName: 'Online',
        date: '2026-08-12',
    ));

    $assert($statuses[0]->id === 1 && $statuses[0]->name === 'Confirmed');
    $assert($categories[0]->description === 'Return');
    $assert($categories[0]->raw['color'] === '#ffffff');
    $assert($occupation->items[0]->totalValidScheduleTime === 480);
    $assert($occupation->items[0]->totalAppointmentTime === 120);
    $assert($occupation->items[0]->totalEvent === 4);
    $assert($occupation->items[0]->totalUnavailableTime === 60);
    $assert($occupation->items[0]->scheduleOccupation === 25.0);
    $assert($online->id === 90 && $online->status === 'created');
    $assert($online->raw['PatientName'] === 'Online');
});

$test('patient operations use current casing and create fields', function () use ($assert): void {
    $transport = (new FakeTransport())
        ->queue(new Response(200, '{}'))
        ->queue(new Response(200, '{}'))
        ->queue(new Response(200, '[]'))
        ->queue(new Response(200, '{}'))
        ->queue(new Response(200, '{}'));
    $client = ClinicorpClient::make('u', 't', 'sub', transport: $transport);

    $client->patients()->get(12);
    $client->patients()->create(new CreatePatientData(name: 'Synthetic', phone: '+5500000000000'));
    $client->patients()->birthdays();
    $client->patients()->appointments(12);
    $client->patients()->estimateTotals(new PatientEstimateTotalsQuery('2026-08-01', '2026-08-31', 5));

    $assert($transport->requests[0]->query === ['subscriber_id' => 'sub', 'PatientId' => 12]);
    $assert($transport->requests[1]->json['MobilePhone'] === '+5500000000000');
    $assert(! isset($transport->requests[1]->json['Phone']));
    $assert($transport->requests[2]->query === ['subscriber_id' => 'sub']);
    $assert($transport->requests[3]->query === ['PatientId' => 12]);
    $assert($transport->requests[4]->query['business_id'] === 5);
});

$test('lookup resources preserve endpoint-specific subscriber behavior', function () use ($assert): void {
    $transport = (new FakeTransport())
        ->queue(new Response(200, '[]'))
        ->queue(new Response(200, '[]'))
        ->queue(new Response(200, '[]'))
        ->queue(new Response(200, '[]'))
        ->queue(new Response(200, '[]'))
        ->queue(new Response(200, '[]'));
    $client = ClinicorpClient::make('u', 't', 'sub', transport: $transport);

    $client->businesses()->list();
    $client->businesses()->chairs(2);
    $client->professionals()->list();
    $client->professionals()->list(true);
    $client->procedures()->list();
    $client->procedures()->specialties();

    $assert($transport->requests[0]->query === ['subscriber_id' => 'sub']);
    $assert($transport->requests[1]->query === ['subscriber_id' => 'sub', 'Clinic_BusinessId' => 2]);
    $assert($transport->requests[2]->query === []);
    $assert($transport->requests[3]->query === ['fromOnlineScheduling' => true]);
    $assert($transport->requests[4]->query === []);
    $assert($transport->requests[5]->query === ['subscriber_id' => 'sub']);
});

$test('analytics estimates and financial resources normalize common date ranges', function () use ($assert): void {
    $transport = new FakeTransport();
    for ($i = 0; $i < 9; $i++) $transport->queue(new Response(200, '[]'));
    $client = ClinicorpClient::make('u', 't', 'sub', transport: $transport);
    $range = new DateRange('2026-08-01', '2026-08-31');

    $client->analytics()->results($range);
    $client->estimates()->get(88);
    $client->estimates()->list($range, 5);
    $client->financial()->averageInstallments($range, 5);
    $client->financial()->cashFlow($range, 5);
    $client->financial()->invoices($range, 5);
    $client->financial()->payments($range, 5);
    $client->financial()->receipts($range, 5);
    $client->financial()->summary($range, 5);

    $assert($transport->requests[0]->query['subscriber_id'] === 'sub');
    $assert($transport->requests[1]->query['treatment_id'] === 88);
    $assert($transport->requests[2]->query['clinic_id'] === 5);
    $assert($transport->requests[3]->query['business_id'] === 5);
    $assert($transport->requests[3]->query['group_by'] === 'month');
});

$test('payments sales and operational resources preserve flags and casing contracts', function () use ($assert): void {
    $transport = new FakeTransport();
    for ($i = 0; $i < 6; $i++) $transport->queue(new Response(200, '[]'));
    $client = ClinicorpClient::make('u', 't', 'sub', transport: $transport);
    $range = new DateRange('2026-08-01', '2026-08-31');

    $client->payments()->list(
        $range,
        dateType: 'payment',
        amountWithDiscounts: true,
        includeTotalAmount: true,
    );
    $client->payments()->healthInsuranceClaims($range, 'OPEN');
    $client->sales()->estimatesAndConversion($range, 4);
    $client->sales()->revenueBySpecialty($range, 4);
    $client->operational()->missGoals($range, 4);
    $client->operational()->salesGoals($range, 4);

    $assert($transport->requests[0]->query['date_type'] === 'payment');
    $assert($transport->requests[0]->query['get_amount_with_discounts'] === 'X');
    $assert($transport->requests[0]->query['include_total_amount'] === 'X');
    $assert($transport->requests[1]->query['type'] === 'OPEN');
    $assert($transport->requests[2]->query['business_id'] === 4);
    $assert($transport->requests[3]->query['businessId'] === 4);
    $assert($transport->requests[4]->query['isAPI'] === 'X');
    $assert($transport->requests[5]->query['business_id'] === 4);
});

$test('CRM file migration and product writes map exact current DTO contracts', function () use ($assert): void {
    $transport = (new FakeTransport())
        ->queue(new Response(200, '{}'))
        ->queue(new Response(200, '{}'))
        ->queue(new Response(200, '{}'))
        ->queue(new Response(200, '{}'))
        ->queue(new Response(200, '{}'));
    $client = ClinicorpClient::make('u', 't', 'sub', transport: $transport);

    $client->crm()->addLead(new CreateLeadData(
        name: 'Synthetic Lead',
        boardName: 'Board',
    ));
    $client->files()->upload(new UploadFileData(
        url: 'https://example.test/file.pdf',
        patientId: 10,
    ));
    $client->migrations()->uploadUrl('https://example.test/export.zip');
    $client->migrations()->createFromFile(new CreateFileMigrationData(
        fileName: 'https://example.test/export.zip',
    ));
    $productItem = new ProductOrderItem(
        code: 'SKU-1',
        name: 'Synthetic Product',
        quantity: 2,
        unitPrice: 10.5,
        unitOfMeasurement: 'UN',
    );
    $client->products()->createOrder(new CreateProductOrderData(
        clinic: 'CLINIC-1',
        orderCode: 'ORDER-1',
        orderDate: '2026-08-12',
        products: [$productItem],
    ));

    $assert($transport->requests[0]->json['subscriber_id'] === 'sub');
    $assert($transport->requests[0]->json['Name'] === 'Synthetic Lead');
    $assert($transport->requests[0]->json['BoardName'] === 'Board');
    $assert($transport->requests[1]->json[0]['Url'] === 'https://example.test/file.pdf');
    $assert($transport->requests[1]->json[0]['PatinetId'] === 10);
    $assert($transport->requests[2]->json[0]['SubscriptionId'] === 'sub');
    $assert($transport->requests[2]->json[0]['DataAccess']['FileName'] === 'https://example.test/export.zip');
    $assert($transport->requests[3]->json[0]['SubscriptionId'] === 'sub');
    $assert($transport->requests[3]->json[0]['DataAccess']['FileName'] === 'https://example.test/export.zip');
    $assert($transport->requests[4]->json['clinic'] === 'CLINIC-1');
    $assert($transport->requests[4]->json['orderCode'] === 'ORDER-1');
    $assert($transport->requests[4]->json['orderDate'] === '2026-08-12');
    $assert($transport->requests[4]->json['products'][0]['code'] === 'SKU-1');
    $assert($transport->requests[4]->json['products'][0]['quantity'] === 2);
});

$test('subscriber-scoped operations fail before HTTP when subscriber is absent', function () use ($assert): void {
    $transport = new FakeTransport();
    $client = ClinicorpClient::make('u', 't', transport: $transport);

    try {
        $client->appointments()->list(new ListAppointmentsQuery('2026-08-01', '2026-08-01', 1));
        throw new RuntimeException('Expected ConfigurationException was not thrown.');
    } catch (ConfigurationException) {
        $assert($transport->requests === []);
    }
});

$test('invalid appointment time and inverted date range fail before HTTP', function () use ($assert): void {
    try {
        new CreateAppointmentData('Synthetic', '2026-08-01', '10:30', '10:00', 1, 2);
        throw new RuntimeException('Expected ValidationException was not thrown.');
    } catch (ValidationException) {
        $assert(true);
    }

    try {
        new DateRange('2026-08-02', '2026-08-01');
        throw new RuntimeException('Expected ValidationException was not thrown.');
    } catch (ValidationException) {
        $assert(true);
    }
});

$test('authentication, rate-limit and generic API errors are normalized', function () use ($assert): void {
    $transport = (new FakeTransport())
        ->queue(new Response(401, '{"Error":"AUTH","Message":"No"}'))
        ->queue(new Response(429, '{"Error":"RATE","Message":"Wait"}', ['retry-after' => '3']))
        ->queue(new Response(400, '{"Error":12,"Message":"Bad input"}'));
    $client = ClinicorpClient::make('u', 't', 'sub', transport: $transport);

    try {
        $client->groups()->subscribers();
        throw new RuntimeException('Expected AuthenticationException was not thrown.');
    } catch (AuthenticationException $exception) {
        $assert($exception->status === 401);
    }

    try {
        $client->groups()->subscribers();
        throw new RuntimeException('Expected RateLimitException was not thrown.');
    } catch (RateLimitException $exception) {
        $assert($exception->status === 429 && $exception->clinicorpError === 'RATE');
    }

    try {
        $client->groups()->subscribers();
        throw new RuntimeException('Expected ApiException was not thrown.');
    } catch (ApiException $exception) {
        $assert($exception->status === 400);
        $assert($exception->clinicorpError === 12);
        $assert(($exception->payload['Message'] ?? null) === '[REDACTED]');
    }
});

$test('error metadata preserves request id and retry-after while redacting sensitive payload fields', function () use ($assert): void {
    $transport = (new FakeTransport())->queue(new Response(
        429,
        '{"Error":"RATE","Message":"Slow down","Email":"person@example.test","nested":{"MobilePhone":"+5521999999999","safe":"ok"}}',
        ['x-request-id' => 'req-123', 'retry-after' => '30']
    ));
    $client = ClinicorpClient::make('u', 't', transport: $transport);

    try {
        $client->groups()->subscribers();
        throw new RuntimeException('Expected RateLimitException was not thrown.');
    } catch (RateLimitException $exception) {
        $assert($exception->requestId === 'req-123');
        $assert($exception->retryAfterSeconds === 30);
        $encodedPayload = json_encode($exception->payload, JSON_THROW_ON_ERROR);
        $assert(! str_contains($encodedPayload, 'person@example.test'));
        $assert(! str_contains($encodedPayload, '+5521999999999'));
        $assert($exception->payload['nested']['safe'] === 'ok');
    }
});

$passed = 0;
foreach ($tests as $name => $callback) {
    try {
        $callback();
        $passed++;
        fwrite(STDOUT, "[PASS] {$name}\n");
    } catch (Throwable $exception) {
        fwrite(STDERR, "[FAIL] {$name}\n  ".get_class($exception).': '.$exception->getMessage()."\n");
        exit(1);
    }
}

fwrite(STDOUT, "\n{$passed}/".count($tests)." tests passed.\n");
