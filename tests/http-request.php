<?php

declare(strict_types=1);

require __DIR__.'/bootstrap.php';

use Kelver\Clinicorp\ClinicorpClient;
use Kelver\Clinicorp\Exceptions\ValidationException;
use Kelver\Clinicorp\Http\Request;
use Kelver\Clinicorp\Http\Response;
use Kelver\Clinicorp\Tests\Fakes\FakeTransport;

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

$expectValidation(
    static fn () => new Request("GET\r\nX-Injected: yes", 'https://example.test/rest/v1'),
    'HTTP methods must reject control/header-injection characters.'
);
$expectValidation(
    static fn () => new Request('GET', 'file:///etc/passwd'),
    'Native HTTP requests must reject non-HTTP(S) schemes.'
);
$expectValidation(
    static fn () => new Request('GET', 'https://user:secret@example.test/rest/v1'),
    'HTTP request URLs must reject embedded credentials.'
);
$expectValidation(
    static fn () => new Request('GET', 'https://example.test/rest/v1?token=secret'),
    'HTTP request URLs must keep query values in the dedicated query argument.'
);
$expectValidation(
    static fn () => new Request('GET', 'https://example.test/rest/v1#fragment'),
    'HTTP request URLs must reject fragments.'
);
$expectValidation(
    static fn () => new Request('GET', 'https://example.test/rest/v1', headers: ['X-Test' => "ok\r\nInjected: yes"]),
    'HTTP header values must reject CR/LF injection.'
);
$expectValidation(
    static fn () => new Request('GET', 'https://example.test/rest/v1', headers: ["Bad Header" => 'value']),
    'HTTP header names must be valid tokens.'
);
$expectValidation(
    static fn () => new Request('GET', 'https://example.test/rest/v1', query: ['nested' => ['value']]),
    'HTTP query parameters must reject nested/non-scalar values.'
);
$expectValidation(
    static fn () => new Request('GET', 'https://example.test/rest/v1', timeout: INF),
    'HTTP request timeout must reject non-finite values.'
);

$request = new Request(
    'get',
    'http://localhost:8080/rest/v1',
    headers: ['Accept' => 'application/json'],
    query: ['term' => 'a b', 'page' => 2],
);
$assert(
    $request->uri() === 'http://localhost:8080/rest/v1?term=a%20b&page=2',
    'Valid query parameters must retain RFC3986 serialization.'
);

foreach (['url', 'headers', 'query', 'json'] as $parameterName) {
    $parameter = new ReflectionParameter([Request::class, '__construct'], $parameterName);
    $assert(
        $parameter->getAttributes(SensitiveParameter::class) !== [],
        "Request {$parameterName} should be marked SensitiveParameter."
    );
}

$transport = (new FakeTransport())->queue(new Response(200, '{}'));
$client = ClinicorpClient::make('api-user', 'token', transport: $transport);
$expectValidation(
    static fn () => $client->request('GET', 'https://evil.example/path'),
    'Raw Clinicorp endpoints must reject absolute URLs.'
);
$expectValidation(
    static fn () => $client->request('GET', '/group/list_subscribers?token=secret'),
    'Raw Clinicorp endpoints must keep query values in the dedicated query argument.'
);
$expectValidation(
    static fn () => $client->request('GET', '/../v2/private'),
    'Raw Clinicorp endpoints must reject path traversal.'
);
$expectValidation(
    static fn () => $client->request('GET', '/%2e%2e/v2/private'),
    'Raw Clinicorp endpoints must reject encoded path traversal.'
);
$expectValidation(
    static fn () => $client->request('GET', '/group%2flist_subscribers'),
    'Raw Clinicorp endpoints must reject encoded forward-slash separators.'
);
$expectValidation(
    static fn () => $client->request('GET', '/group%5clist_subscribers'),
    'Raw Clinicorp endpoints must reject encoded backslash separators.'
);
$expectValidation(
    static fn () => $client->request('GET', '/group/%0d%0alist_subscribers'),
    'Raw Clinicorp endpoints must reject encoded CR/LF control characters.'
);
$assert(count($transport->requests) === 0, 'Invalid raw endpoints must fail before transport.');

$result = $client->request('GET', '/group/list_subscribers', query: ['page' => 1]);
$assert($result === [], 'Valid raw endpoint should still return decoded JSON payload.');
$rawRequest = $transport->lastRequest();
$assert(
    $rawRequest->url === 'https://api.clinicorp.com/rest/v1/group/list_subscribers'
    && $rawRequest->query === ['page' => 1],
    'Valid raw endpoint must preserve path/query separation.'
);

$endpointParameter = new ReflectionParameter([ClinicorpClient::class, 'request'], 'endpoint');
$assert(
    $endpointParameter->getAttributes(SensitiveParameter::class) !== [],
    'Raw Clinicorp endpoint should be marked SensitiveParameter.'
);

fwrite(STDOUT, "HTTP request invariant tests passed.\n");
