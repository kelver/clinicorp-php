<?php

declare(strict_types=1);

namespace Kelver\Clinicorp\DTO\Appointment;

use DateTimeInterface;
use Kelver\Clinicorp\Exceptions\ValidationException;
use Kelver\Clinicorp\Support\Date;

final readonly class OnlineAvailableTimesQuery
{
    public function __construct(
        #[\SensitiveParameter] public string $codeLink,
        public DateTimeInterface|string $date,
    ) {
        if (trim($this->codeLink) === '') {
            throw new ValidationException('Clinicorp online scheduling code link is required.');
        }
    }

    /** @return array<string, scalar> */
    public function toQuery(#[\SensitiveParameter] string $subscriberId): array
    {
        return [
            'subscriber_id' => $subscriberId,
            'date' => Date::ymd($this->date),
            'code_link' => $this->codeLink,
        ];
    }
}
