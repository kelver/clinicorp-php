<?php

declare(strict_types=1);

namespace Kelver\Clinicorp\DTO\Payment;

use Kelver\Clinicorp\DTO\Common\DateRange;

final readonly class PaymentListQuery
{
    public function __construct(
        public DateRange $range,
        public ?string $dateType = null,
        public bool $amountWithDiscounts = false,
        public bool $includeTotalAmount = false,
    ) {}

    /** @return array<string, scalar> */
    public function toQuery(#[\SensitiveParameter] string $subscriberId): array
    {
        $query = [
            'subscriber_id' => $subscriberId,
            ...$this->range->toQuery(),
        ];

        if ($this->dateType !== null && trim($this->dateType) !== '') {
            $query['date_type'] = $this->dateType;
        }
        if ($this->amountWithDiscounts) {
            $query['get_amount_with_discounts'] = 'X';
        }
        if ($this->includeTotalAmount) {
            $query['include_total_amount'] = 'X';
        }

        return $query;
    }
}
