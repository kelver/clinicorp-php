<?php

declare(strict_types=1);

use Kelver\Clinicorp\ClinicorpClient;
use Kelver\Clinicorp\DTO\Appointment\AvailableTimesQuery;
use Kelver\Clinicorp\DTO\Appointment\CreateAppointmentData;
use Kelver\Clinicorp\DTO\Appointment\ListAppointmentsQuery;
use Kelver\Clinicorp\Support\SchemaInspector;

$autoloadCandidates = [
    dirname(__DIR__).'/vendor/autoload.php',
    dirname(__DIR__, 3).'/autoload.php',
];
$autoload = null;
foreach ($autoloadCandidates as $candidate) {
    if (is_file($candidate)) {
        $autoload = $candidate;
        break;
    }
}
if ($autoload === null) {
    fwrite(STDERR, "Composer autoload.php was not found. Run Composer install in the repository or consuming application.\n");
    exit(2);
}
require $autoload;

$env = static function (string $name, ?string $default = null): ?string {
    $value = getenv($name);
    return $value === false || $value === '' ? $default : $value;
};

$describe = static function (string $label, mixed $value, bool $schema): void {
    fwrite(STDOUT, $label.' response type: '.get_debug_type($value)."\n");
    if (is_array($value)) {
        fwrite(STDOUT, $label.' top-level count: '.count($value)."\n");
    }
    if ($schema) {
        fwrite(STDOUT, $label." response schema (values removed):\n");
        fwrite(STDOUT, json_encode(SchemaInspector::describe($value), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR)."\n");
    }
};

$looksLikePlaceholder = static function (?string $value): bool {
    if ($value === null) {
        return false;
    }

    $value = trim($value);
    if ($value === '') {
        return false;
    }

    if (in_array(strtoupper($value), ['X', 'Y', 'ID', 'CLINIC_ID', 'PROFESSIONAL_ID', 'REAL_CLINIC_ID', 'REAL_PROFESSIONAL_ID'], true)) {
        return true;
    }

    return str_contains($value, '<') || str_contains($value, '>');
};

$username = $env('CLINICORP_USERNAME');
$token = $env('CLINICORP_TOKEN');
$subscriberId = $env('CLINICORP_SUBSCRIBER_ID');
$schema = $env('CLINICORP_SMOKE_SCHEMA', '0') === '1';
if (! $username || ! $token) {
    fwrite(STDERR, "Set CLINICORP_USERNAME and CLINICORP_TOKEN before running this smoke test.\n");
    exit(2);
}

$client = ClinicorpClient::make($username, $token, $subscriberId);
if (! $subscriberId) {
    fwrite(STDOUT, "Subscriber ID is not configured. Running read-only credential/group diagnostics; no write will occur.\n\n");

    $professionals = $client->professionals()->list();
    fwrite(STDOUT, 'Credential check succeeded; professional records returned: '.count($professionals)."\n\n");

    $franchiseUnits = $client->groups()->subscribers();
    $describe('Franchise/group units', $franchiseUnits, $schema);

    fwrite(STDOUT, "\n");
    $groupClinics = $client->groups()->subscribersWithClinics();
    $describe('Group clinic info', $groupClinics, $schema);

    fwrite(STDOUT, "\nThese group endpoints are not a universal Subscriber ID discovery mechanism.\n");
    fwrite(STDOUT, "For a normal/non-franchise account, an empty franchise-unit list can be valid.\n");
    fwrite(STDOUT, "Obtain a trusted subscriber/account context from Clinicorp/account administration or an existing integration, validate it with read-only calls, set CLINICORP_SUBSCRIBER_ID, and run again.\n");
    exit(0);
}

fwrite(STDOUT, "Authenticated with subscriber context. Reading clinics...\n");
$clinics = $client->businesses()->list();
fwrite(STDOUT, 'Clinic records returned: '.count($clinics)."\n");

fwrite(STDOUT, "\nReading professionals...\n");
$professionals = $client->professionals()->list();
fwrite(STDOUT, 'Professional records returned: '.count($professionals)."\n");

$clinicId = $env('CLINICORP_SMOKE_CLINIC_ID');
$professionalId = $env('CLINICORP_SMOKE_PROFESSIONAL_ID');
$date = $env('CLINICORP_SMOKE_DATE');
if (! $clinicId || ! $professionalId || ! $date) {
    fwrite(STDOUT, "\nRead-only discovery succeeded. To inspect availability, set real IDs returned by Clinicorp:\n");
    fwrite(STDOUT, "  CLINICORP_SMOKE_CLINIC_ID=<real clinic ID>\n  CLINICORP_SMOKE_PROFESSIONAL_ID=<real professional ID>\n  CLINICORP_SMOKE_DATE=YYYY-MM-DD\n");
    exit(0);
}

if ($looksLikePlaceholder($clinicId) || $looksLikePlaceholder($professionalId)) {
    fwrite(STDERR, "Smoke configuration contains a placeholder instead of a real Clinicorp ID. Use IDs returned by businesses()->list() and professionals()->list(); do not send X/Y/<ID> placeholders to the API.\n");
    exit(2);
}

fwrite(STDOUT, "\nReading free slots for {$date}...\n");
$slots = $client->appointments()->availableTimes(new AvailableTimesQuery(
    professionalId: $professionalId,
    clinicId: $clinicId,
    from: $date,
    to: $date,
));
$describe('Availability', $slots, $schema);

if ($env('CLINICORP_SMOKE_CREATE', '0') !== '1') {
    fwrite(STDOUT, "\nNo write performed. Set CLINICORP_SMOKE_CREATE=1 plus FROM/TO after choosing a real free slot.\n");
    exit(0);
}

$fromTime = $env('CLINICORP_SMOKE_FROM');
$toTime = $env('CLINICORP_SMOKE_TO');
if (! $fromTime || ! $toTime) {
    fwrite(STDERR, "CLINICORP_SMOKE_FROM and CLINICORP_SMOKE_TO are required when CREATE=1.\n");
    exit(2);
}

$patientName = $env('CLINICORP_SMOKE_PATIENT', 'Clinicorp SDK Synthetic '.date('Ymd-His'));
fwrite(STDOUT, "\nWRITE ENABLED: creating one synthetic appointment at {$date} {$fromTime}-{$toTime}.\n");
$created = $client->appointments()->create(new CreateAppointmentData(
    patientName: $patientName,
    date: $date,
    fromTime: $fromTime,
    toTime: $toTime,
    clinicId: $clinicId,
    dentistId: $professionalId,
    mobilePhone: $env('CLINICORP_SMOKE_PHONE'),
    email: $env('CLINICORP_SMOKE_EMAIL'),
));
fwrite(STDOUT, 'Create returned appointment id: '.($created->id === null ? '(not exposed)' : (string) $created->id)."\n");

fwrite(STDOUT, "Reading target day to verify round-trip...\n");
$appointments = $client->appointments()->list(new ListAppointmentsQuery(
    from: $date,
    to: $date,
    businessId: $clinicId,
    includeCanceled: true,
));
$matches = array_values(array_filter(
    $appointments->items,
    static fn ($appointment): bool => $appointment->patientName === $patientName,
));
if ($matches === []) {
    fwrite(STDERR, "Create returned, but the synthetic appointment was not found in the day list. No raw patient payload was printed.\n");
    exit(1);
}

$appointmentId = $created->id ?? $matches[0]->id;
fwrite(STDOUT, "Round-trip verified.\n");
if ($env('CLINICORP_SMOKE_KEEP', '0') === '1') {
    fwrite(STDOUT, "CLINICORP_SMOKE_KEEP=1: synthetic appointment intentionally retained.\n");
    exit(0);
}
if ($appointmentId === null) {
    fwrite(STDERR, "Unable to resolve an appointment ID for cleanup. Cancel it manually in Clinicorp.\n");
    exit(1);
}

fwrite(STDOUT, "Canceling synthetic appointment for cleanup...\n");
$client->appointments()->cancel($appointmentId);

fwrite(STDOUT, "Re-reading active appointments to verify cleanup...\n");
$activeAfterCancel = $client->appointments()->list(new ListAppointmentsQuery(
    from: $date,
    to: $date,
    businessId: $clinicId,
));
$stillActive = array_values(array_filter(
    $activeAfterCancel->items,
    static fn ($appointment): bool => $appointment->id === $appointmentId || $appointment->patientName === $patientName,
));
if ($stillActive !== []) {
    fwrite(STDERR, "Cancel returned, but the synthetic appointment is still present in the active-only day list. Verify Clinicorp cancellation semantics manually.\n");
    exit(1);
}

fwrite(STDOUT, "Cleanup verified: the synthetic appointment is absent from the active-only day list.\n");
