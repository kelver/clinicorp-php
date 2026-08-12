<?php

declare(strict_types=1);

namespace Kelver\Clinicorp\DTO\Common;

use DateTimeInterface;
use Kelver\Clinicorp\Exceptions\ValidationException;
use Kelver\Clinicorp\Support\Date;

final readonly class DateRange
{
    public function __construct(
        public DateTimeInterface|string $from,
        public DateTimeInterface|string $to,
    ) {
        if ($this->to() < $this->from()) {
            throw new ValidationException('Date range end must be on or after the start date.');
        }
    }

    public function from(): string
    {
        return Date::ymd($this->from);
    }

    public function to(): string
    {
        return Date::ymd($this->to);
    }

    /** @return array{from:string,to:string} */
    public function toQuery(): array
    {
        return ['from' => $this->from(), 'to' => $this->to()];
    }
}
