<?php

declare(strict_types=1);

namespace Kelver\Clinicorp\DTO\Appointment;

use DateTimeInterface;
use Kelver\Clinicorp\DTO\Common\DateRange;
use Kelver\Clinicorp\Support\Date;
use Kelver\Clinicorp\Support\Identifier;

final readonly class ScheduleOccupationQuery
{
    public function __construct(
        public DateTimeInterface|string $from,
        public DateTimeInterface|string $to,
        #[\SensitiveParameter] public int|string|null $businessId = null,
        public ?string $groupBy = 'month',
    ) {
        new DateRange($this->from, $this->to);
    }

    /** @return array<string, scalar> */
    public function toQuery(#[\SensitiveParameter] string $subscriberId): array
    {
        $query = [
            'subscriber_id' => $subscriberId,
            'from' => Date::ymd($this->from),
            'to' => Date::ymd($this->to),
        ];

        if ($this->groupBy !== null && trim($this->groupBy) !== '') {
            $query['group_by'] = $this->groupBy;
        }

        $businessId = $this->businessId;
        if ($businessId !== null && Identifier::present($businessId)) {
            $query['business_id'] = Identifier::forApi($businessId);
        }

        return $query;
    }
}
