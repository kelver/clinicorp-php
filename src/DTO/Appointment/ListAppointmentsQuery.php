<?php

declare(strict_types=1);

namespace Kelver\Clinicorp\DTO\Appointment;

use DateTimeInterface;
use Kelver\Clinicorp\DTO\Common\DateRange;
use Kelver\Clinicorp\Exceptions\ValidationException;
use Kelver\Clinicorp\Support\Date;
use Kelver\Clinicorp\Support\Identifier;

final readonly class ListAppointmentsQuery
{
    public function __construct(
        public DateTimeInterface|string $from,
        public DateTimeInterface|string $to,
        #[\SensitiveParameter] public int|string $businessId,
        #[\SensitiveParameter] public int|string|null $patientId = null,
        #[\SensitiveParameter] public int|string|null $professionalId = null,
        public bool $includeCanceled = false,
    ) {
        new DateRange($this->from, $this->to);
        if (! Identifier::present($this->businessId)) {
            throw new ValidationException('Business/clinic ID is required to list appointments.');
        }
    }

    /** @return array<string, scalar> */
    public function toQuery(#[\SensitiveParameter] string $subscriberId): array
    {
        $query = [
            'subscriber_id' => $subscriberId,
            'from' => Date::ymd($this->from),
            'to' => Date::ymd($this->to),
            'businessId' => Identifier::forApi($this->businessId),
        ];

        $patientId = $this->patientId;
        if ($patientId !== null && Identifier::present($patientId)) {
            $query['patientId'] = Identifier::forApi($patientId);
        }

        $professionalId = $this->professionalId;
        if ($professionalId !== null && Identifier::present($professionalId)) {
            $query['professionalId'] = Identifier::forApi($professionalId);
        }

        if ($this->includeCanceled) {
            $query['includeCanceled'] = true;
        }

        return $query;
    }
}
