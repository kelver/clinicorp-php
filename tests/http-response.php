<?php

declare(strict_types=1);

require __DIR__.'/bootstrap.php';

use Kelver\Clinicorp\Exceptions\TransportException;
use Kelver\Clinicorp\Http\Response;

$assert = static function (bool $condition, string $message): void {
    if (! $condition) {
        throw new RuntimeException($message);
    }
};

$expectTransport = static function (callable $callback, string $message) use ($assert): void {
    try {
        $callback();
    } catch (TransportException) {
        return;
    }

    $assert(false, $message);
};

$expectTransport(static fn () => new Response(99, ''), 'Response status below HTTP range must fail.');
$expectTransport(static fn () => new Response(600, ''), 'Response status above HTTP range must fail.');
$expectTransport(
    static fn () => new Response(200, '{}', ['Bad Header' => 'value']),
    'Response header names must be valid HTTP tokens.'
);
$expectTransport(
    static fn () => new Response(200, '{}', ['X-Test' => "safe\r\nInjected: yes"]),
    'Response header values must reject CR/LF.'
);

$response = new Response(200, '{"ok":true}', ['X-Request-Id' => 'request-123']);
$assert($response->json() === ['ok' => true], 'Response JSON should decode as an associative array.');
$assert($response->header('x-request-id') === 'request-123', 'Response header lookup must remain case-insensitive.');
$assert((new Response(204, ''))->json() === null, 'Empty response bodies should decode to null.');
$expectTransport(static fn () => (new Response(200, '<html>not-json</html>'))->json(), 'Invalid JSON response bodies must fail as TransportException.');

foreach (['body', 'headers'] as $parameterName) {
    $parameter = new ReflectionParameter([Response::class, '__construct'], $parameterName);
    $assert(
        $parameter->getAttributes(SensitiveParameter::class) !== [],
        "Response {$parameterName} should be marked SensitiveParameter."
    );
}

fwrite(STDOUT, "HTTP response invariant tests passed.\n");
