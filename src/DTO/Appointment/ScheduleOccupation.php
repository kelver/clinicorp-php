<?php

declare(strict_types=1);

namespace Kelver\Clinicorp\DTO\Appointment;

use Kelver\Clinicorp\Support\Payload;

final readonly class ScheduleOccupation
{
    /** @param array<string, mixed> $raw */
    public function __construct(
        public ?int $totalValidScheduleTime,
        public ?int $totalAppointmentTime,
        public int|string|null $totalEvent,
        public ?int $totalUnavailableTime,
        public ?float $scheduleOccupation,
        public array $raw,
    ) {}

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        $event = Payload::first($data, 'TotalEvent', 'totalEvent');

        return new self(
            totalValidScheduleTime: Payload::nullableInt(Payload::first($data, 'TotalValidScheduleTime', 'totalValidScheduleTime')),
            totalAppointmentTime: Payload::nullableInt(Payload::first($data, 'TotalAppointmentTime', 'totalAppointmentTime')),
            totalEvent: is_int($event) || is_string($event) ? $event : (is_numeric($event) ? (string) $event : null),
            totalUnavailableTime: Payload::nullableInt(Payload::first($data, 'TotalUnavailableTime', 'totalUnavailableTime')),
            scheduleOccupation: Payload::nullableFloat(Payload::first($data, 'ScheduleOccupation', 'scheduleOccupation')),
            raw: $data,
        );
    }
}
