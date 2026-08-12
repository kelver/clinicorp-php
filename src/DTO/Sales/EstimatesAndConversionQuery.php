<?php

declare(strict_types=1);

namespace Kelver\Clinicorp\DTO\Sales;

use Kelver\Clinicorp\DTO\Common\DateRange;
use Kelver\Clinicorp\Support\Identifier;

final readonly class EstimatesAndConversionQuery
{
    public function __construct(
        public DateRange $range,
        #[\SensitiveParameter] public int|string $businessId,
        public ?string $groupBy = 'month',
    ) {
        Identifier::required($this->businessId, 'Business/clinic ID for estimates and conversion');
    }

    /** @return array<string, scalar> */
    public function toQuery(#[\SensitiveParameter] string $subscriberId): array
    {
        $query = [
            'subscriber_id' => $subscriberId,
            ...$this->range->toQuery(),
            'business_id' => Identifier::forApi($this->businessId),
        ];

        if ($this->groupBy !== null && trim($this->groupBy) !== '') {
            $query['group_by'] = $this->groupBy;
        }

        return $query;
    }
}
