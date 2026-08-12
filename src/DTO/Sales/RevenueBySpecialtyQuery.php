<?php

declare(strict_types=1);

namespace Kelver\Clinicorp\DTO\Sales;

use Kelver\Clinicorp\DTO\Common\DateRange;
use Kelver\Clinicorp\Support\Identifier;

final readonly class RevenueBySpecialtyQuery
{
    public function __construct(
        public DateRange $range,
        #[\SensitiveParameter] public int|string|null $businessId = null,
        #[\SensitiveParameter] public int|string|null $patientId = null,
    ) {}

    /** @return array<string, scalar> */
    public function toQuery(#[\SensitiveParameter] string $subscriberId): array
    {
        $query = [
            'subscriber_id' => $subscriberId,
            ...$this->range->toQuery(),
        ];

        if ($this->businessId !== null && Identifier::present($this->businessId)) {
            $query['businessId'] = Identifier::forApi($this->businessId);
        }
        if ($this->patientId !== null && Identifier::present($this->patientId)) {
            $query['patientId'] = Identifier::forApi($this->patientId);
        }

        return $query;
    }
}
