<?php

declare(strict_types=1);

namespace Kelver\Clinicorp\DTO\Payment;

use Kelver\Clinicorp\DTO\Common\DateRange;
use Kelver\Clinicorp\Exceptions\ValidationException;

final readonly class HealthInsuranceClaimsQuery
{
    public function __construct(
        public DateRange $range,
        public string $type = 'ALL',
    ) {
        if (trim($this->type) === '') {
            throw new ValidationException('Health-insurance claim reconciliation type cannot be blank.');
        }
    }

    /** @return array<string, scalar> */
    public function toQuery(#[\SensitiveParameter] string $subscriberId): array
    {
        return [
            'subscriber_id' => $subscriberId,
            ...$this->range->toQuery(),
            'type' => $this->type,
        ];
    }
}
