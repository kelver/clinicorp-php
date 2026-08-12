<?php

declare(strict_types=1);

namespace Kelver\Clinicorp\DTO\Appointment;

use DateTimeInterface;
use Kelver\Clinicorp\DTO\Common\DateRange;
use Kelver\Clinicorp\Exceptions\ValidationException;
use Kelver\Clinicorp\Support\Date;

final readonly class OnlineAvailableDaysQuery
{
    public function __construct(
        #[\SensitiveParameter] public string $codeLink,
        public DateTimeInterface|string|null $from = null,
        public DateTimeInterface|string|null $to = null,
        public bool $includeHolidays = false,
        public bool $showAvailableTimes = false,
    ) {
        if (trim($this->codeLink) === '') {
            throw new ValidationException('Clinicorp online scheduling code link is required.');
        }
        if ($this->from !== null && $this->to !== null) {
            new DateRange($this->from, $this->to);
        }
    }

    /** @return array<string, scalar> */
    public function toQuery(#[\SensitiveParameter] string $subscriberId): array
    {
        $query = [
            'subscriber_id' => $subscriberId,
            'code_link' => $this->codeLink,
        ];

        if ($this->from !== null) {
            $query['from'] = Date::ymd($this->from);
        }

        if ($this->to !== null) {
            $query['to'] = Date::ymd($this->to);
        }

        if ($this->includeHolidays) {
            $query['includeHolidays'] = true;
        }

        if ($this->showAvailableTimes) {
            $query['showAvailableTimes'] = true;
        }

        return $query;
    }
}
