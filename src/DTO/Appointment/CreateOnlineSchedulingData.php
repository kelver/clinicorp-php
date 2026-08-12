<?php

declare(strict_types=1);

namespace Kelver\Clinicorp\DTO\Appointment;

use DateTimeInterface;
use Kelver\Clinicorp\Exceptions\ValidationException;
use Kelver\Clinicorp\Support\Date;
use Kelver\Clinicorp\Support\Identifier;

final readonly class CreateOnlineSchedulingData
{
    public function __construct(
        #[\SensitiveParameter] public string $patientName,
        public DateTimeInterface|string $date,
        #[\SensitiveParameter] public int|string|null $clinicId = null,
        #[\SensitiveParameter] public int|string|null $dentistId = null,
        public ?bool $alreadyPatient = null,
        #[\SensitiveParameter] public ?string $codeLink = null,
        #[\SensitiveParameter] public ?string $email = null,
        public ?string $fromTime = null,
        public ?bool $isOnlineScheduling = null,
        #[\SensitiveParameter] public ?string $mobilePhone = null,
        #[\SensitiveParameter] public ?string $notesPatient = null,
        #[\SensitiveParameter] public ?string $otherDocumentId = null,
        #[\SensitiveParameter] public ?string $otherPhones = null,
        #[\SensitiveParameter] public ?string $schedulingReason = null,
        public ?string $toTime = null,
        public ?string $type = null,
    ) {
        if (trim($this->patientName) === '') {
            throw new ValidationException('Patient name is required.');
        }
        if (($this->fromTime === null) !== ($this->toTime === null)) {
            throw new ValidationException('fromTime and toTime must be provided together for online scheduling.');
        }
        if ($this->fromTime !== null && $this->toTime !== null) {
            self::assertTime($this->fromTime, 'fromTime');
            self::assertTime($this->toTime, 'toTime');
            if ($this->toTime <= $this->fromTime) {
                throw new ValidationException('Online scheduling toTime must be later than fromTime.');
            }
        }
    }

    /** @return array<string, mixed> */
    public function toPayload(): array
    {
        $payload = ['PatientName' => $this->patientName, 'date' => Date::ymd($this->date)];

        $clinicId = $this->clinicId;
        if ($clinicId !== null && Identifier::present($clinicId)) {
            $payload['Clinic_BusinessId'] = Identifier::forApi($clinicId);
        }

        $dentistId = $this->dentistId;
        if ($dentistId !== null && Identifier::present($dentistId)) {
            $payload['Dentist_PersonId'] = Identifier::forApi($dentistId);
        }

        $optional = [
            'AlreadyPatient' => $this->alreadyPatient,
            'CodeLink' => $this->codeLink,
            'Email' => $this->email,
            'fromTime' => $this->fromTime,
            'IsOnlineScheduling' => $this->isOnlineScheduling,
            'MobilePhone' => $this->mobilePhone,
            'NotesPatient' => $this->notesPatient,
            'OtherDocumentId' => $this->otherDocumentId,
            'OtherPhones' => $this->otherPhones,
            'SchedulingReason' => $this->schedulingReason,
            'toTime' => $this->toTime,
            'Type' => $this->type,
        ];
        foreach ($optional as $key => $value) {
            if ($value === null) {
                continue;
            }
            if (is_string($value) && trim($value) === '') {
                continue;
            }
            $payload[$key] = $value;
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
