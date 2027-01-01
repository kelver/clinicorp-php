<?php

declare(strict_types=1);

use Kelver\Clinicorp\Tools\Support\OfficialSpec;

require __DIR__.'/Support/OfficialSpec.php';

// Usage: php tools/sync-official-contract.php [--check] [path/to/swagger-ui-init.js]
$arguments = array_slice($argv, 1);
$check = in_array('--check', $arguments, true);
$files = array_values(array_diff($arguments, ['--check']));
$source = $files[0] ?? OfficialSpec::URL;

$script = @file_get_contents($source, false, stream_context_create(['http' => ['timeout' => 30]]));
if ($script === false) {
    fwrite(STDERR, "Unable to read the official Clinicorp documentation.\n");
    exit(2);
}

$target = dirname(__DIR__).'/resources/official-contract.json';
$operations = OfficialSpec::operations(OfficialSpec::extract($script));

if ($check) {
    $current = json_decode((string) file_get_contents($target), true)['operations'] ?? [];
    $changed = [];
    foreach (array_unique([...array_keys($current), ...array_keys($operations)]) as $key) {
        if (($current[$key] ?? null) !== ($operations[$key] ?? null)) {
            $changed[] = $key;
        }
    }
    if ($changed !== []) {
        fwrite(STDERR, "The official API changed:\n - ".implode("\n - ", $changed)."\n");
        exit(1);
    }
    echo 'Official contract is current: '.count($operations)." operations.\n";
    exit(0);
}

file_put_contents($target, json_encode([
    'source' => OfficialSpec::URL,
    'synced_at' => gmdate('Y-m-d'),
    'operations' => $operations,
], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR)."\n");
echo 'Wrote '.count($operations)." operations to resources/official-contract.json. Now run: composer generate\n";
