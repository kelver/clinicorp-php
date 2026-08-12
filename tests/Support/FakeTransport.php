<?php

declare(strict_types=1);

namespace Kelver\Clinicorp\Tests\Support;

use Kelver\Clinicorp\Contracts\Transport;
use Kelver\Clinicorp\Http\Request;
use Kelver\Clinicorp\Http\Response;
use RuntimeException;

final class FakeTransport implements Transport
{
    /** @var list<Request> */
    public array $requests = [];

    /** @var list<Response> */
    private array $responses = [];

    public function queue(Response ...$responses): self
    {
        array_push($this->responses, ...$responses);

        return $this;
    }

    public function send(Request $request): Response
    {
        $this->requests[] = $request;

        return array_shift($this->responses)
            ?? throw new RuntimeException('FakeTransport has no queued response.');
    }

    public function lastRequest(): Request
    {
        return $this->requests[array_key_last($this->requests)]
            ?? throw new RuntimeException('No request was sent.');
    }
}
