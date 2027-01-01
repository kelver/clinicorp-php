<?php

declare(strict_types=1);

// Exercises the bundled transport over real HTTP against a local server.
require __DIR__.'/bootstrap.php';

use Kelver\Clinicorp\ClientOptions;
use Kelver\Clinicorp\ClinicorpClient;
use Kelver\Clinicorp\Exceptions\ApiException;
use Kelver\Clinicorp\Exceptions\RateLimitException;

set_error_handler(static function (int $severity, string $message): bool {
    if ((error_reporting() & $severity) === 0) {
        return false;
    }
    throw new RuntimeException($message);
});

$assert = static function (bool $condition, string $message): void {
    if (! $condition) {
        throw new RuntimeException($message);
    }
};

$probe = stream_socket_server('tcp://127.0.0.1:0');
$address = (string) stream_socket_get_name($probe, false);
fclose($probe);

$null = PHP_OS_FAMILY === 'Windows' ? 'NUL' : '/dev/null';
$server = proc_open(
    [PHP_BINARY, '-S', $address, __DIR__.'/fixtures/echo-server.php'],
    [1 => ['file', $null, 'w'], 2 => ['file', $null, 'w']],
    $pipes,
);

try {
    for ($attempt = 0; $attempt < 100 && @fsockopen('127.0.0.1', (int) substr($address, strrpos($address, ':') + 1)) === false; $attempt++) {
        usleep(50000);
    }

    $client = ClinicorpClient::make('user', 'token', 'sub', new ClientOptions(baseUrl: "http://{$address}/rest/v1"));

    $get = $client->request('GET', '/echo', query: ['Name' => 'Maria & José', 'id' => '1,2']);
    $assert($get['method'] === 'GET' && $get['query'] === ['Name' => 'Maria & José', 'id' => '1,2'], 'Query values must arrive intact.');
    $assert($get['authorization'] === 'Basic '.base64_encode('user:token'), 'Basic authentication must be sent.');

    $post = $client->request('POST', '/echo', json: ['PatientName' => 'João', 'url' => 'https://example.test/a']);
    $assert($post['contentType'] === 'application/json', 'JSON requests declare their content type.');
    $assert($post['body'] === '{"PatientName":"João","url":"https://example.test/a"}', 'JSON body must arrive unescaped.');

    try {
        $client->request('GET', '/limited');
        throw new LogicException('Expected a rate limit.');
    } catch (RateLimitException $exception) {
        $assert($exception->retryAfterSeconds === 7, 'Retry-After comes from the real response headers.');
    }

    try {
        $client->request('GET', '/redirect');
        throw new LogicException('Expected the redirect to fail.');
    } catch (ApiException $exception) {
        $assert($exception->status === 302, 'Redirects are not followed, so credentials stay on the configured host.');
    }
} finally {
    proc_terminate($server);
    proc_close($server);
}

echo "Native transport tests passed.\n";
