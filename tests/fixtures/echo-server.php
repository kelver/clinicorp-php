<?php

declare(strict_types=1);

// Router for `php -S`, used only by tests/native-transport.php.
$path = (string) parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if ($path === '/rest/v1/limited') {
    http_response_code(429);
    header('Retry-After: 7');
    echo '{"Error":"RATE"}';

    return;
}
if ($path === '/rest/v1/redirect') {
    header('Location: /rest/v1/elsewhere', true, 302);
    echo '{}';

    return;
}

header('Content-Type: application/json');
echo json_encode([
    'method' => $_SERVER['REQUEST_METHOD'],
    'path' => $path,
    'query' => $_GET,
    'body' => file_get_contents('php://input'),
    'authorization' => $_SERVER['HTTP_AUTHORIZATION'] ?? null,
    'contentType' => $_SERVER['CONTENT_TYPE'] ?? null,
]);
