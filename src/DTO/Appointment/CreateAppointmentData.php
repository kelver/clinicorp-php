<?php

declare(strict_types=1);

namespace Kelver\Clinicorp\DTO\Appointment;

use DateTimeInterface;
use Kelver\Clinicorp\Exceptions\ValidationException;
use Kelver\Clinicorp\Support\Date;
use Kelver\Clinicorp\Support\Identifier;

final readonly class CreateAppointmentData
{
    public function __construct(
        #[\SensitiveParameter] public string $patientName,
        public DateTimeInterface|string $date,
        public string $fromTime,
        public string $toTime,
        #[\SensitiveParameter] public int|string $clinicId,
        #[\SensitiveParameter] public int|string $dentistId,
        #[\SensitiveParameter] public ?string $mobilePhone = null,
        #[\SensitiveParameter] public ?string $email = null,
        #[\SensitiveParameter] public int|string|null $patientPersonId = null,
        public ?string $categoryColor = null,
        public ?string $categoryDescription = null,
        #[\SensitiveParameter] public ?string $procedures = null,
        #[\SensitiveParameter] public int|string|null $scheduleToId = null,
        public ?string $scheduleToType = null,
    ) {
        if (trim($this->patientName) === '') {
            throw new ValidationException('Patient name is required.');
        }
        Identifier::required($this->clinicId, 'Clinic ID');
        Identifier::required($this->dentistId, 'Dentist/professional ID');
        self::assertTime($this->fromTime, 'fromTime');
        self::assertTime($this->toTime, 'toTime');
        if ($this->toTime <= $this->fromTime) {
            throw new ValidationException('Appointment toTime must be later than fromTime.');
        }
    }

    /** @return array<string, mixed> */
    public function toPayload(): array
    {
        $payload = [
            'PatientName' => $this->patientName,
            'date' => Date::ymd($this->date),
            'fromTime' => $this->fromTime,
            'toTime' => $this->toTime,
            'Clinic_BusinessId' => Identifier::forApi($this->clinicId),
            'Dentist_PersonId' => Identifier::forApi($this->dentistId),
        ];

        $optionalStrings = [
            'MobilePhone' => $this->mobilePhone,
            'Email' => $this->email,
            'CategoryColor' => $this->categoryColor,
            'CategoryDescription' => $this->categoryDescription,
            'Procedures' => $this->procedures,
            'ScheduleToType' => $this->scheduleToType,
        ];
        foreach ($optionalStrings as $key => $value) {
            if ($value !== null && trim($value) !== '') {
                $payload[$key] = $value;
            }
        }

        $patientPersonId = $this->patientPersonId;
        if ($patientPersonId !== null && Identifier::present($patientPersonId)) {
            $payload['Patient_PersonId'] = Identifier::forApi($patientPersonId);
        }

        $scheduleToId = $this->scheduleToId;
        if ($scheduleToId !== null && Identifier::present($scheduleToId)) {
            $payload['ScheduleToId'] = Identifier::forApi($scheduleToId);
        }

        return $payload;
    }

    private static function assertTime(string $time, string $field): void
    {
        if (preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $time) !== 1) {
            throw new ValidationException("{$field} must use 24-hour HH:mm format.");
        }
    }
}
