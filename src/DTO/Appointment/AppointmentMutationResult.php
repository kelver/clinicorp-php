<?php

declare(strict_types=1);

namespace Kelver\Clinicorp\DTO\Appointment;

use Kelver\Clinicorp\Support\Payload;

final readonly class AppointmentMutationResult
{
    /** @param array<string, mixed> $raw */
    public function __construct(
        public ?bool $success,
        public ?string $status,
        public ?string $message,
        public array $raw,
    ) {}

    public static function fromPayload(mixed $payload): self
    {
        $data = is_array($payload) ? $payload : ['value' => $payload];

        return new self(
            success: Payload::nullableBool(Payload::first($data, 'Success', 'success', 'Ok', 'ok', 'value')),
            status: Payload::nullableString(Payload::first($data, 'Status', 'status')),
            message: Payload::nullableString(Payload::first($data, 'Message', 'message')),
            raw: $data,
        );
    }
}
