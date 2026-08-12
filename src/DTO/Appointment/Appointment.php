<?php

declare(strict_types=1);

namespace Kelver\Clinicorp\DTO\Appointment;

use Kelver\Clinicorp\Support\Payload;

final readonly class Appointment
{
    /** @param array<string, mixed> $raw */
    public function __construct(
        public ?int $id,
        public ?int $patientPersonId,
        public ?string $patientName,
        public ?string $mobilePhone,
        public ?string $email,
        public ?string $date,
        public ?string $fromTime,
        public ?string $toTime,
        public ?int $dentistPersonId,
        public ?int $clinicBusinessId,
        public ?string $status,
        public array $raw,
    ) {}

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self(
            id: Payload::nullableInt(Payload::first(
                $data,
                'id', 'Id', 'ID', 'AppointmentId', 'AppointmentID', 'Appointment_ID', 'Appointment_Id',
                'appointment_id', 'appointmentId', 'ScheduleId', 'Schedule_ID'
            )),
            patientPersonId: Payload::nullableInt(Payload::first($data, 'Patient_PersonId', 'PatientPersonId', 'PatientId')),
            patientName: Payload::nullableString(Payload::first($data, 'PatientName', 'patientName', 'Name')),
            mobilePhone: Payload::nullableString(Payload::first($data, 'MobilePhone', 'Phone', 'mobilePhone')),
            email: Payload::nullableString(Payload::first($data, 'Email', 'email')),
            date: Payload::nullableString(Payload::first($data, 'date', 'Date', 'AppointmentDate', 'SK_DateFirstTime')),
            fromTime: Payload::nullableString(Payload::first($data, 'FromTime', 'fromTime', 'StartTime')),
            toTime: Payload::nullableString(Payload::first($data, 'ToTime', 'toTime', 'EndTime')),
            dentistPersonId: Payload::nullableInt(Payload::first(
                $data,
                'Dentist_PersonId', 'ProfessionalId', 'DentistPersonId', 'Professional_PersonId', 'ProfessionalPersonId'
            )),
            clinicBusinessId: Payload::nullableInt(Payload::first($data, 'Clinic_BusinessId', 'BusinessId', 'ClinicBusinessId')),
            status: Payload::nullableString(Payload::first($data, 'Status', 'status', 'AppointmentStatus')),
            raw: $data,
        );
    }
}
