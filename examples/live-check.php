<?php

declare(strict_types=1);

/*
 * Read-only check of the SDK against your own Clinicorp account. It calls GET
 * operations that change nothing and reports, by field NAME only, where the real
 * responses differ from the official contract. No values are printed.
 *
 * CLINICORP_USERNAME, CLINICORP_TOKEN, CLINICORP_SUBSCRIBER_ID are required.
 * CLINICORP_CHECK_CODE_LINK also checks the online scheduling reads.
 */

use Kelver\Clinicorp\ClinicorpClient;
use Kelver\Clinicorp\Exceptions\ApiException;
use Kelver\Clinicorp\Exceptions\ClinicorpException;
use Kelver\Clinicorp\Exceptions\UnexpectedResponseException;
use Kelver\Clinicorp\Responses\ApiResponse;
use Kelver\Clinicorp\Support\SchemaInspector;

foreach ([dirname(__DIR__).'/vendor/autoload.php', dirname(__DIR__, 3).'/autoload.php', dirname(__DIR__).'/tests/bootstrap.php'] as $autoload) {
    if (is_file($autoload)) {
        require $autoload;
        break;
    }
}

$env = static fn (string $name): ?string => getenv($name) ?: null;
if (! $env('CLINICORP_USERNAME') || ! $env('CLINICORP_TOKEN') || ! $env('CLINICORP_SUBSCRIBER_ID')) {
    fwrite(STDERR, "Set CLINICORP_USERNAME, CLINICORP_TOKEN and CLINICORP_SUBSCRIBER_ID.\n");
    exit(2);
}

$options = $env('CLINICORP_BASE_URL') ? new Kelver\Clinicorp\ClientOptions(baseUrl: $env('CLINICORP_BASE_URL')) : null;
$client = ClinicorpClient::make($env('CLINICORP_USERNAME'), $env('CLINICORP_TOKEN'), $env('CLINICORP_SUBSCRIBER_ID'), $options);
$from = date('Y-m-d', strtotime('-29 days'));
$to = date('Y-m-d');
$failures = 0;

/** @return list<string> */
$differences = static function (mixed $result): array {
    $notes = [];
    foreach (is_array($result) ? array_slice($result, 0, 50) : [$result] as $item) {
        if (! $item instanceof ApiResponse) {
            continue;
        }
        foreach (array_diff_key(get_object_vars($item)["raw"], array_flip($item::fields())) as $key => $_) {
            // Keys named after data (such as specialties) are only counted.
            $notes[] = preg_match('/^[A-Za-z_]{1,40}$/', (string) $key) === 1 ? "undocumented field {$key}" : 'undocumented dynamic key';
        }
        foreach (get_object_vars($item) as $name => $value) {
            if ($name !== 'raw' && $value === null) {
                $notes[] = "empty property {$name}";
            }
        }
    }

    return array_values(array_unique($notes));
};

$run = static function (string $label, Closure $call) use ($differences, &$failures): mixed {
    try {
        $result = $call();
        $count = is_array($result) ? ' ('.count($result).')' : '';
        echo "OK    {$label}{$count}\n";
        foreach ($differences($result) as $note) {
            echo "        {$note}\n";
        }

        return $result;
    } catch (UnexpectedResponseException $exception) {
        echo "SHAPE {$label}\n        ".json_encode(SchemaInspector::describe($exception->payload))."\n";
    } catch (ApiException $exception) {
        echo "HTTP  {$label}: {$exception->status}\n";
    } catch (ClinicorpException $exception) {
        echo "FAIL  {$label}: {$exception->getMessage()}\n";
    }
    $failures++;

    return null;
};

$clinics = $run('businesses()->list', fn () => $client->businesses()->list());
$professionals = $run('professionals()->list', fn () => $client->professionals()->list());
$run('users()->list', fn () => $client->users()->list());
$run('groups()->subscribers', fn () => $client->groups()->subscribers());
$run('groups()->subscribersWithClinics', fn () => $client->groups()->subscribersWithClinics());
$run('procedures()->list', fn () => $client->procedures()->list());
$run('procedures()->specialties', fn () => $client->procedures()->specialties());
$run('appointments()->categories', fn () => $client->appointments()->categories());
$run('appointments()->statuses', fn () => $client->appointments()->statuses());
$run('appointments()->list', fn () => $client->appointments()->list($from, $to, includeAssigns: true, includeCanceled: true));
$run('appointments()->info', fn () => $client->appointments()->info($from, $to, groupBy: 'month'));
$run('analytics()->results', fn () => $client->analytics()->results($from, $to));
$estimates = $run('estimates()->list', fn () => $client->estimates()->list($from, $to));
$run('financial()->summary', fn () => $client->financial()->summary($from, $to));
$run('financial()->receipts', fn () => $client->financial()->receipts($from, $to));
$run('financial()->invoices', fn () => $client->financial()->invoices($from, $to));
$run('financial()->averageInstallments', fn () => $client->financial()->averageInstallments($from, $to, groupBy: 'month'));
$run('operational()->missGoals', fn () => $client->operational()->missGoals($from, $to));
$run('operational()->salesGoals', fn () => $client->operational()->salesGoals($from, $to));
$birthdays = $run('patients()->birthdays', fn () => $client->patients()->birthdays());
$run('patients()->estimateTotals', fn () => $client->patients()->estimateTotals($from, $to));
$run('payments()->list', fn () => $client->payments()->list($from, $to));
$run('payments()->healthInsuranceClaims', fn () => $client->payments()->healthInsuranceClaims($from, $to, Kelver\Clinicorp\Enums\ClaimStatusFilter::All));
$run('sales()->estimatesAndConversion', fn () => $client->sales()->estimatesAndConversion($from, $to, groupBy: 'month'));
$run('sales()->revenueBySpecialty', fn () => $client->sales()->revenueBySpecialty($from, $to));
$run('sales()->opportunities', fn () => $client->sales()->opportunities($from, $to));
$run('crm()->activeCampaigns', fn () => $client->crm()->activeCampaigns());

if (! empty($estimates) && $estimates[0]->treatmentId !== null) {
    $run('estimates()->get', fn () => $client->estimates()->get($estimates[0]->treatmentId));
}
if (! empty($birthdays) && $birthdays[0]->patientId !== null) {
    $run('patients()->get', fn () => $client->patients()->get($birthdays[0]->patientId));
    $run('patients()->appointments', fn () => $client->patients()->appointments($birthdays[0]->patientId));
}
$clinicId = $clinics[0]->id ?? null;
if ($clinicId !== null) {
    $run('businesses()->chairs', fn () => $client->businesses()->chairs($clinicId));
    $run('appointments()->occupation', fn () => $client->appointments()->occupation($from, $to, $clinicId));
    $run('financial()->cashFlow', fn () => $client->financial()->cashFlow($from, $to, $clinicId));
    $run('financial()->payments', fn () => $client->financial()->payments($from, $to, $clinicId));
    if (! empty($professionals) && $professionals[0]->id !== null) {
        $run('businesses()->availableTimes', fn () => $client->businesses()->availableTimes($professionals[0]->id, $clinicId, $to, $to));
    }
}
if ($codeLink = $env('CLINICORP_CHECK_CODE_LINK')) {
    $run('appointments()->availableDays', fn () => $client->appointments()->availableDays($codeLink, showAvailableTimes: true));
    $run('appointments()->onlineAvailableTimes', fn () => $client->appointments()->onlineAvailableTimes($to, $codeLink));
}

echo $failures === 0 ? "\nAll read checks answered in the documented shape.\n" : "\n{$failures} check(s) need attention.\n";
exit($failures === 0 ? 0 : 1);
