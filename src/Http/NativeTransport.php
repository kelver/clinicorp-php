<?php

declare(strict_types=1);

namespace Kelver\Clinicorp\Http;

use JsonException;
use Kelver\Clinicorp\Contracts\Transport;
use Kelver\Clinicorp\Exceptions\TransportException;

final class NativeTransport implements Transport
{
    public function send(Request $request): Response
    {
        $headers = $request->headers;
        $body = null;

        if ($request->json !== null) {
            try {
                $body = json_encode($request->json, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            } catch (JsonException $exception) {
                throw new TransportException('Unable to encode Clinicorp request body.', previous: $exception);
            }

            $headers['Content-Type'] ??= 'application/json';
        }

        $headerLines = [];
        foreach ($headers as $name => $value) {
            $headerLines[] = $name.': '.$value;
        }

        $context = stream_context_create([
            'http' => [
                'method' => strtoupper($request->method),
                'header' => implode("\r\n", $headerLines),
                'content' => $body ?? '',
                'ignore_errors' => true,
                'timeout' => $request->timeout,
                'follow_location' => 0,
                'protocol_version' => 1.1,
            ],
        ]);

        /** @var list<string> $http_response_header */
        $http_response_header = [];
        $responseBody = @file_get_contents($request->uri(), false, $context);
        $responseHeaders = $http_response_header;

        if ($responseBody === false && $responseHeaders === []) {
            // Do not append PHP's raw stream error: it normally embeds the full
            // request URI and can therefore expose subscriber/patient query data.
            throw new TransportException('Unable to reach Clinicorp API.');
        }

        $status = $this->statusFromHeaders($responseHeaders);

        return new Response(
            status: $status,
            body: $responseBody === false ? '' : $responseBody,
            headers: $this->normalizeHeaders($responseHeaders),
        );
    }

    /** @param list<string> $headers */
    private function statusFromHeaders(array $headers): int
    {
        $status = null;
        foreach ($headers as $header) {
            if (preg_match('/^HTTP\/\S+\s+(\d{3})/', $header, $matches) === 1) {
                $status = (int) $matches[1];
            }
        }

        if ($status !== null) {
            return $status;
        }

        throw new TransportException('Clinicorp response did not contain an HTTP status line.');
    }

    /**
     * @param list<string> $headers
     * @return array<string, string>
     */
    private function normalizeHeaders(array $headers): array
    {
        $normalized = [];

        foreach ($headers as $header) {
            if (preg_match('/^HTTP\/\S+\s+\d{3}/', $header) === 1) {
                // PHP can expose multiple header blocks (for example 100 Continue
                // followed by the final response). Metadata must come from the
                // final block only.
                $normalized = [];
                continue;
            }

            if (! str_contains($header, ':')) {
                continue;
            }

            [$name, $value] = explode(':', $header, 2);
            $normalized[strtolower(trim($name))] = trim($value);
        }

        return $normalized;
    }
}
