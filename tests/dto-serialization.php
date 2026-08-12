<?php

declare(strict_types=1);

require __DIR__.'/bootstrap.php';

use Kelver\Clinicorp\ClinicorpClient;
use Kelver\Clinicorp\DTO\Appointment\AppointmentInfoQuery;
use Kelver\Clinicorp\DTO\Appointment\CreateAppointmentData;
use Kelver\Clinicorp\DTO\Appointment\CreateOnlineSchedulingData;
use Kelver\Clinicorp\DTO\Appointment\ScheduleOccupationQuery;
use Kelver\Clinicorp\DTO\File\UploadFileData;
use Kelver\Clinicorp\DTO\Patient\CreatePatientData;
use Kelver\Clinicorp\DTO\Product\CreateProductOrderData;
use Kelver\Clinicorp\DTO\Product\ProductOrderItem;
use Kelver\Clinicorp\Exceptions\ValidationException;
use Kelver\Clinicorp\Http\Response;
use Kelver\Clinicorp\Tests\Support\FakeTransport;

$assert = static function (bool $condition, string $message): void {
    if (! $condition) {
        throw new RuntimeException($message);
    }
};

$direct = new CreateAppointmentData(
    patientName: 'Paciente Sintético',
    date: '2026-08-12',
    fromTime: '10:00',
    toTime: '10:30',
    clinicId: '6123456789012345',
    dentistId: '4987654321098765',
    mobilePhone: '   ',
    email: '   ',
    patientPersonId: '5123456789012345',
    categoryDescription: '   ',
    procedures: '   ',
    scheduleToId: '4123456789012345',
    scheduleToType: 'slot',
);
$directPayload = $direct->toPayload();
foreach (['MobilePhone', 'Email', 'CategoryDescription', 'Procedures'] as $key) {
    $assert(! array_key_exists($key, $directPayload), "Blank direct appointment field {$key} must be omitted.");
}
$assert($directPayload['Clinic_BusinessId'] === 6123456789012345, 'Canonical decimal clinic ID strings must be serialized as integers.');
$assert($directPayload['Dentist_PersonId'] === 4987654321098765, 'Canonical decimal professional ID strings must be serialized as integers.');
$assert($directPayload['Patient_PersonId'] === 5123456789012345, 'Canonical decimal patient ID strings must be serialized as integers.');
$assert($directPayload['ScheduleToId'] === 4123456789012345, 'Canonical decimal schedule IDs must be serialized as integers.');

$online = new CreateOnlineSchedulingData(
    patientName: 'Paciente Sintético',
    date: '2026-08-12',
    clinicId: '6123456789012345',
    dentistId: '4987654321098765',
    alreadyPatient: false,
    codeLink: '   ',
    email: '   ',
    isOnlineScheduling: false,
    mobilePhone: '   ',
    notesPatient: '   ',
    otherDocumentId: '   ',
    otherPhones: '   ',
    schedulingReason: '   ',
    type: '   ',
);
$onlinePayload = $online->toPayload();
foreach (['CodeLink', 'Email', 'MobilePhone', 'NotesPatient', 'OtherDocumentId', 'OtherPhones', 'SchedulingReason', 'Type'] as $key) {
    $assert(! array_key_exists($key, $onlinePayload), "Blank online scheduling field {$key} must be omitted.");
}
$assert($onlinePayload['Clinic_BusinessId'] === 6123456789012345, 'Online clinic ID strings must be emitted as integers.');
$assert($onlinePayload['Dentist_PersonId'] === 4987654321098765, 'Online professional ID strings must be emitted as integers.');
$assert(array_key_exists('AlreadyPatient', $onlinePayload) && $onlinePayload['AlreadyPatient'] === false, 'Explicit false AlreadyPatient must not be dropped.');
$assert(array_key_exists('IsOnlineScheduling', $onlinePayload) && $onlinePayload['IsOnlineScheduling'] === false, 'Explicit false IsOnlineScheduling must not be dropped.');

$infoQuery = (new AppointmentInfoQuery('2026-08-01', '2026-08-31', groupBy: '   '))->toQuery('subscriber-test');
$assert(! array_key_exists('group_by', $infoQuery), 'Blank appointment-info groupBy must be omitted.');
$occupationQuery = (new ScheduleOccupationQuery('2026-08-01', '2026-08-31', groupBy: '   '))->toQuery('subscriber-test');
$assert(! array_key_exists('group_by', $occupationQuery), 'Blank occupation groupBy must be omitted.');

$patient = new CreatePatientData(
    name: 'Paciente Sintético',
    email: '   ',
    phone: '   ',
    document: '   ',
    documentId: '   ',
    notes: '   ',
    sex: '   ',
    ignoreSameDocument: true,
);
$patientPayload = $patient->toPayload('subscriber-test');
foreach (['Email', 'MobilePhone', 'OtherDocumentId', 'DocumentId', 'Notes', 'Sex'] as $key) {
    $assert(! array_key_exists($key, $patientPayload), "Blank patient field {$key} must be omitted.");
}
$assert(($patientPayload['IgnoreSameDoc'] ?? null) === 'X', 'Explicit patient duplicate-document bypass must retain upstream X serialization.');
$assert(! array_key_exists('IgnoreSameName', $patientPayload), 'False patient duplicate-name bypass must remain omitted.');

$file = new UploadFileData(
    url: 'https://files.example.test/synthetic.pdf',
    patientId: '   ',
    patientName: '   ',
    responseWebhookUrl: '   ',
);
$filePayload = $file->toPayload();
$assert($filePayload === [['Url' => 'https://files.example.test/synthetic.pdf']], 'File payload must omit blank optional context.');

$fileWithPatient = new UploadFileData(url: 'https://files.example.test/synthetic.pdf', patientId: '5123456789012345');
$assert(($fileWithPatient->toPayload()[0]['PatinetId'] ?? null) === 5123456789012345, 'Observed PatinetId field must emit canonical decimal patient IDs as integers.');
$fileWithTextPatient = new UploadFileData(url: 'https://files.example.test/synthetic.pdf', patientId: 'PATIENT-1');
$assert(($fileWithTextPatient->toPayload()[0]['PatinetId'] ?? null) === 'PATIENT-1', 'Non-numeric patient identifiers must remain strings.');

try {
    new UploadFileData(url: '   ', localFile: '   ');
    throw new RuntimeException('Expected file source validation failure.');
} catch (ValidationException) {
}

$productItem = new ProductOrderItem(
    code: 'SKU-1',
    name: 'Produto Sintético',
    quantity: 1,
    unitPrice: 10.5,
    unitOfMeasurement: 'UN',
    description: '   ',
    brand: '   ',
    lot: '   ',
    notes: '   ',
    storageLocation: '   ',
    supplier: '   ',
);
$productItemPayload = $productItem->toPayload();
foreach (['description', 'brand', 'lot', 'notes', 'storageLocation', 'supplier'] as $key) {
    $assert(! array_key_exists($key, $productItemPayload), "Blank product item field {$key} must be omitted.");
}
$productOrder = new CreateProductOrderData('6123456789012345', 'ORDER-1', '2026-08-12', [$productItem]);
$productPayload = $productOrder->toPayload();
$assert(($productPayload['clinic'] ?? null) === 6123456789012345 && ($productPayload['orderCode'] ?? null) === 'ORDER-1', 'Numeric-string clinic IDs must be emitted as integers in product orders.');
$leadingZeroOrder = new CreateProductOrderData('00123', 'ORDER-2', '2026-08-12', [$productItem]);
$assert(($leadingZeroOrder->toPayload()['clinic'] ?? null) === '00123', 'Leading-zero identifiers must not be lossy-coerced to integers.');
try {
    new CreateProductOrderData('CLINIC-1', 'ORDER-1', '2026-08-12', [new stdClass()]);
    throw new RuntimeException('Expected typed product order item validation failure.');
} catch (ValidationException) {
}

$semanticTransport = (new FakeTransport())->queue(new Response(200, '"PatientNameAlreadyExists"'));
$semanticClient = ClinicorpClient::make('u', 't', 'subscriber-test', transport: $semanticTransport);
$semanticResult = $semanticClient->appointments()->create(new CreateAppointmentData(
    patientName: 'Paciente Existente',
    date: '2026-08-12',
    fromTime: '11:00',
    toTime: '11:30',
    clinicId: '6123456789012345',
    dentistId: '4987654321098765',
));
$assert($semanticResult->id === null, 'HTTP 200 without an appointment ID must not be treated as a successful create.');
$assert(($semanticResult->raw['Result'] ?? null) === 'PatientNameAlreadyExists', 'Scalar Clinicorp create result must be preserved in Appointment::raw.');

fwrite(STDOUT, "DTO serialization hygiene tests passed.\n");
