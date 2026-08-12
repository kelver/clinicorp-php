<?php

declare(strict_types=1);

namespace Kelver\Clinicorp\DTO\Appointment;

use DateTimeInterface;
use Kelver\Clinicorp\DTO\Common\DateRange;
use Kelver\Clinicorp\Exceptions\ValidationException;
use Kelver\Clinicorp\Support\Date;
use Kelver\Clinicorp\Support\Identifier;

final readonly class AvailableTimesQuery
{
    public function __construct(
        #[\SensitiveParameter] public int|string $professionalId,
        #[\SensitiveParameter] public int|string $clinicId,
        public DateTimeInterface|string $from,
        public DateTimeInterface|string $to,
    ) {
        new DateRange($this->from, $this->to);
        if (! Identifier::present($this->professionalId)) {
            throw new ValidationException('Professional ID is required for availability.');
        }
        if (! Identifier::present($this->clinicId)) {
            throw new ValidationException('Clinic ID is required for availability.');
        }
    }

    /** @return array<string, scalar> */
    public function toQuery(): array
    {
        return [
            'professionalId' => Identifier::forApi($this->professionalId),
            'clinicId' => Identifier::forApi($this->clinicId),
            'fromDate' => Date::compact($this->from),
            'toDate' => Date::compact($this->to),
        ];
    }
}
