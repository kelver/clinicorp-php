<?php

declare(strict_types=1);

namespace Kelver\Clinicorp;

use Kelver\Clinicorp\Auth\Credentials;
use Kelver\Clinicorp\Contracts\Transport;
use Kelver\Clinicorp\Exceptions\ApiException;
use Kelver\Clinicorp\Exceptions\AuthenticationException;
use Kelver\Clinicorp\Exceptions\RateLimitException;
use Kelver\Clinicorp\Exceptions\ValidationException;
use Kelver\Clinicorp\Http\NativeTransport;
use Kelver\Clinicorp\Http\Request;
use Kelver\Clinicorp\Resources\AnalyticsResource;
use Kelver\Clinicorp\Resources\CrmResource;
use Kelver\Clinicorp\Resources\EstimatesResource;
use Kelver\Clinicorp\Resources\FilesResource;
use Kelver\Clinicorp\Resources\FinancialResource;
use Kelver\Clinicorp\Resources\MigrationsResource;
use Kelver\Clinicorp\Resources\OperationalResource;
use Kelver\Clinicorp\Resources\PaymentsResource;
use Kelver\Clinicorp\Resources\ProductsResource;
use Kelver\Clinicorp\Resources\SalesResource;
use Kelver\Clinicorp\Resources\AppointmentsResource;
use Kelver\Clinicorp\Resources\BusinessesResource;
use Kelver\Clinicorp\Resources\GroupsResource;
use Kelver\Clinicorp\Resources\PatientsResource;
use Kelver\Clinicorp\Resources\ProceduresResource;
use Kelver\Clinicorp\Resources\ProfessionalsResource;
use Kelver\Clinicorp\Resources\UsersResource;
use Kelver\Clinicorp\Support\Payload;
use Kelver\Clinicorp\Support\Redactor;

final class ClinicorpClient
{
    private readonly ClientOptions $options;
    private readonly Transport $transport;

    public function __construct(
        private readonly Credentials $credentials,
        ?ClientOptions $options = null,
        ?Transport $transport = null,
    ) {
        $this->options = $options ?? new ClientOptions();
        $this->transport = $transport ?? new NativeTransport();
    }

    public static function make(
        #[\SensitiveParameter] string $username,
        #[\SensitiveParameter] string $token,
        #[\SensitiveParameter] ?string $subscriberId = null,
        ?ClientOptions $options = null,
        ?Transport $transport = null,
    ): self {
        return new self(new Credentials($username, $token, $subscriberId), $options, $transport);
    }

    public function forSubscriber(#[\SensitiveParameter] string $subscriberId): self
    {
        return new self($this->credentials->withSubscriberId($subscriberId), $this->options, $this->transport);
    }

    public function credentials(): Credentials
    {
        return $this->credentials;
    }

    public function analytics(): AnalyticsResource
    {
        return new AnalyticsResource($this);
    }

    public function estimates(): EstimatesResource
    {
        return new EstimatesResource($this);
    }

    public function financial(): FinancialResource
    {
        return new FinancialResource($this);
    }

    /** @experimental Not part of the stable v1 surface. */
    public function payments(): PaymentsResource
    {
        return new PaymentsResource($this);
    }

    /** @experimental Not part of the stable v1 surface. */
    public function sales(): SalesResource
    {
        return new SalesResource($this);
    }

    /** @experimental Not part of the stable v1 surface. */
    public function crm(): CrmResource
    {
        return new CrmResource($this);
    }

    public function operational(): OperationalResource
    {
        return new OperationalResource($this);
    }

    public function users(): UsersResource
    {
        return new UsersResource($this);
    }

    public function files(): FilesResource
    {
        return new FilesResource($this);
    }

    /** @experimental Not part of the stable v1 surface. */
    public function migrations(): MigrationsResource
    {
        return new MigrationsResource($this);
    }

    public function products(): ProductsResource
    {
        return new ProductsResource($this);
    }

    public function appointments(): AppointmentsResource
    {
        return new AppointmentsResource($this);
    }

    public function businesses(): BusinessesResource
    {
        return new BusinessesResource($this);
    }

    public function professionals(): ProfessionalsResource
    {
        return new ProfessionalsResource($this);
    }

    public function groups(): GroupsResource
    {
        return new GroupsResource($this);
    }

    public function patients(): PatientsResource
    {
        return new PatientsResource($this);
    }

    public function procedures(): ProceduresResource
    {
        return new ProceduresResource($this);
    }

    /**
     * Low-level escape hatch for endpoints not yet wrapped by a typed resource.
     * Prefer resource methods whenever coverage exists.
     *
     * @param array<string, scalar> $query
     * @param array<string, mixed>|list<mixed>|null $json
     */
    public function request(
        string $method,
        #[\SensitiveParameter] string $endpoint,
        #[\SensitiveParameter] array $query = [],
        #[\SensitiveParameter] ?array $json = null,
    ): mixed {
        $endpoint = self::normalizeEndpoint($endpoint);

        $response = $this->transport->send(new Request(
            method: strtoupper($method),
            url: rtrim($this->options->baseUrl, '/').$endpoint,
            headers: [
                'Accept' => 'application/json',
                'Authorization' => $this->credentials->basicAuthorization(),
                'User-Agent' => $this->options->userAgent,
            ],
            query: $query,
            json: $json,
            timeout: $this->options->timeout,
        ));

        $payload = null;
        $jsonFailure = null;
        try {
            $payload = $response->json();
        } catch (\Kelver\Clinicorp\Exceptions\TransportException $exception) {
            $jsonFailure = $exception;
        }

        if ($response->status >= 200 && $response->status < 300) {
            if ($jsonFailure !== null) {
                throw $jsonFailure;
            }

            return $payload;
        }

        $errorPayload = is_array($payload) ? Redactor::payload($payload) : null;
        $requestId = self::safeRequestId(
            $response->header('x-request-id')
            ?? $response->header('request-id')
            ?? $response->header('x-correlation-id')
        );
        $retryAfter = $response->header('retry-after');
        $retryAfterSeconds = $retryAfter !== null && ctype_digit(trim($retryAfter)) ? (int) trim($retryAfter) : null;
        $rawError = is_array($payload) ? Payload::first($payload, 'Error', 'error') : null;
        $clinicorpError = self::safeExternalError($rawError);

        $message = $jsonFailure !== null
            ? "Clinicorp API returned HTTP {$response->status} with a non-JSON response."
            : "Clinicorp API returned HTTP {$response->status}.";

        if (in_array($response->status, [401, 403], true)) {
            throw new AuthenticationException($message, $response->status, $clinicorpError, $errorPayload, $requestId, $retryAfterSeconds);
        }
        if ($response->status === 429) {
            throw new RateLimitException($message, $response->status, $clinicorpError, $errorPayload, $requestId, $retryAfterSeconds);
        }

        throw new ApiException($message, $response->status, $clinicorpError, $errorPayload, $requestId, $retryAfterSeconds);
    }

    private static function safeExternalError(mixed $value): int|string|null
    {
        if (is_int($value)) {
            return $value;
        }

        if (! is_string($value)) {
            return null;
        }

        $value = trim($value);
        return preg_match('/^[A-Z0-9_.:-]{1,80}$/', $value) === 1 ? $value : null;
    }

    private static function safeRequestId(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $value = trim($value);
        return preg_match('/^[A-Za-z0-9][A-Za-z0-9_.:-]{0,127}$/', $value) === 1 ? $value : null;
    }

    private static function normalizeEndpoint(string $endpoint): string
    {
        $endpoint = trim($endpoint);
        if (
            $endpoint === ''
            || str_contains($endpoint, "\r")
            || str_contains($endpoint, "\n")
            || str_contains($endpoint, '?')
            || str_contains($endpoint, '#')
            || str_contains($endpoint, '\\')
            || preg_match('/^[A-Za-z][A-Za-z0-9+.-]*:/', $endpoint) === 1
        ) {
            throw new ValidationException('Clinicorp endpoint must be a relative API path without scheme, query, fragment or control characters.');
        }

        foreach (explode('/', trim($endpoint, '/')) as $segment) {
            $decoded = rawurldecode($segment);
            if (
                $decoded === '.'
                || $decoded === '..'
                || str_contains($decoded, '/')
                || str_contains($decoded, '\\')
                || str_contains($decoded, "\r")
                || str_contains($decoded, "\n")
            ) {
                throw new ValidationException('Clinicorp endpoint path cannot contain traversal, encoded path separators or control characters.');
            }
        }

        return '/'.ltrim($endpoint, '/');
    }
}
